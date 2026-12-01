<?php

namespace App\Services\Commerce;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductAccess;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuestCheckoutCartHandoff
{
    private const SESSION_KEY = 'guest_checkout_cart_handoff';

    public function begin(Request $request, string $phone): string
    {
        $token = $this->guestCartToken($request);
        $cart = $token
            ? Cart::query()
                ->whereNull('user_id')
                ->where('session_id', $token)
                ->where('status', 'active')
                ->latest('id')
                ->first()
            : null;

        if (! $cart || ! CartItem::query()->where('cart_id', $cart->id)->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'سبد خرید شما خالی است یا نشست آن پایان یافته است. دوباره سبد خرید را بررسی کنید.',
            ]);
        }

        $user = User::query()->where('phone', $phone)->first();
        if ($user && ! $user->is_active) {
            throw ValidationException::withMessages([
                'phone' => 'حساب این شماره موبایل غیرفعال است.',
            ]);
        }

        $request->session()->put(self::SESSION_KEY, [
            'cart_token' => $token,
            'phone' => $phone,
            'expires_at' => now()->addMinutes(30)->timestamp,
        ]);
        $request->session()->put('url.intended', route('checkout.index'));

        return $user ? 'login' : 'register';
    }

    public function assertPhoneMatchesPendingHandoff(Request $request, string $phone): void
    {
        $handoff = $this->pendingHandoff($request);
        if (! $handoff) {
            return;
        }

        if (! hash_equals((string) $handoff['phone'], $phone)) {
            throw ValidationException::withMessages([
                'phone' => 'برای ادامه تسویه، با همان شماره موبایلی که وارد کردید ادامه دهید.',
            ]);
        }
    }

    public function replaceUserCartWithGuestCart(Request $request, User $user, string $phone): array
    {
        $handoff = $this->pendingHandoff($request);
        if (! $handoff) {
            return [];
        }

        $this->assertPhoneMatchesPendingHandoff($request, $phone);

        $removedProductTitles = DB::transaction(function () use ($handoff, $user): array {
            $guestCart = Cart::query()
                ->whereNull('user_id')
                ->where('session_id', $handoff['cart_token'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->latest('id')
                ->first();
            $guestItems = $guestCart
                ? CartItem::query()->where('cart_id', $guestCart->id)->with('product')->orderBy('id')->get()
                : collect();

            // If the guest cart was emptied while authentication was in progress,
            // keep the user's existing cart unchanged.
            if (! $guestCart || $guestItems->isEmpty()) {
                return [];
            }

            Cart::query()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->where('id', '!=', $guestCart->id)
                ->lockForUpdate()
                ->delete();

            $guestProductIds = $guestItems->pluck('product_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
            $ownedProductIds = ProductAccess::query()
                ->where('user_id', $user->id)
                ->whereIn('product_id', $guestProductIds)
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->pluck('product_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $removedProductTitles = $guestItems
                ->filter(fn (CartItem $item) => in_array((int) $item->product_id, $ownedProductIds, true))
                ->unique('product_id')
                ->map(fn (CartItem $item) => trim((string) ($item->product?->title ?: 'محصول')))
                ->values()
                ->all();

            if ($ownedProductIds !== []) {
                CartItem::query()
                    ->where('cart_id', $guestCart->id)
                    ->whereIn('product_id', $ownedProductIds)
                    ->delete();
            }

            $guestCart->forceFill([
                'user_id' => $user->id,
                'session_id' => null,
            ])->save();

            return $removedProductTitles;
        });

        $request->session()->forget(self::SESSION_KEY);
        $request->session()->forget('cart_token');

        return $removedProductTitles;
    }

    public function flashRemovedOwnedProductsNotice(Request $request, array $productTitles): void
    {
        $productTitles = array_values(array_filter(array_map(
            static fn ($title) => trim((string) $title),
            $productTitles
        )));

        if ($productTitles === []) {
            return;
        }

        $visibleTitles = array_slice(array_values(array_unique($productTitles)), 0, 3);
        $titleList = implode('، ', $visibleTitles);
        if (count($productTitles) > count($visibleTitles)) {
            $titleList .= ' و چند محصول دیگر';
        }

        $count = count($productTitles);
        $request->session()->flash('toast', [
            'type' => 'warning',
            'title' => 'اقلام تکراری از سبد حذف شدند',
            'message' => "{$count} محصولی که از قبل در کتابخانه شما بودند از سبد خرید حذف شدند: {$titleList}.",
            'duration' => 10000,
        ]);
    }

    private function pendingHandoff(Request $request): ?array
    {
        $handoff = $request->session()->get(self::SESSION_KEY);
        if (! is_array($handoff)
            || ! is_string($handoff['cart_token'] ?? null)
            || ! is_string($handoff['phone'] ?? null)
            || (int) ($handoff['expires_at'] ?? 0) < now()->timestamp) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $handoff;
    }

    private function guestCartToken(Request $request): ?string
    {
        foreach ([
            $request->cookie('cart_token'),
            $request->session()->get('cart_token'),
            $request->session()->getId(),
        ] as $token) {
            if (is_string($token) && $token !== '') {
                return $token;
            }
        }

        return null;
    }
}
