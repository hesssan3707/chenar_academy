<?php

namespace App\Http\Controllers\Page;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\SocialLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function show(): View
    {
        $settingsLinks = collect([
            (object) [
                'platform' => 'instagram',
                'title' => 'اینستاگرام',
                'url' => $this->settingString('social.instagram.url'),
            ],
            (object) [
                'platform' => 'telegram',
                'title' => 'تلگرام',
                'url' => $this->settingString('social.telegram.url'),
            ],
            (object) [
                'platform' => 'youtube',
                'title' => 'یوتیوب',
                'url' => $this->settingString('social.youtube.url'),
            ],
        ])->filter(fn ($link) => trim((string) ($link->url ?? '')) !== '');

        $socialLinks = $settingsLinks;

        if ($socialLinks->isEmpty() && Schema::hasTable('social_links')) {
            $socialLinks = SocialLink::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        return view('pages.contact', [
            'socialLinks' => $socialLinks,
            'contactName' => (string) (auth()->user()?->name ?? ''),
            'contactPhone' => (string) (auth()->user()?->phone ?? ''),
        ]);
    }

    public function submit(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', Rule::in(['collaboration', 'issue', 'general'])],
            'name' => ['required', 'string', 'max:160'],
            'contact' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $category = (string) ($validated['category'] ?? 'collaboration');
        if ($category === 'collaboration') {
            $request->validate([
                'contact' => ['required', 'string', 'max:30', 'regex:/^[0-9۰-۹٠-٩+\s()-]{7,30}$/u'],
            ]);
        }

        ContactMessage::query()->create([
            'category' => $category,
            'name' => $validated['name'],
            'contact' => $validated['contact'],
            'message' => $validated['message'],
        ]);

        $successMessage = match ($category) {
            'collaboration' => 'درخواست همکاری شما ثبت شد. پس از بررسی، از طریق شماره تماس ثبت‌شده با شما ارتباط می‌گیریم.',
            'issue' => 'گزارش مشکل شما با موفقیت ثبت شد.',
            default => 'پیام شما با موفقیت ثبت شد.',
        };

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $successMessage,
            ], 201);
        }

        return redirect()->route('contact')->with('toast', [
            'type' => 'success',
            'title' => 'پیام ثبت شد',
            'message' => $successMessage,
        ]);
    }
}
