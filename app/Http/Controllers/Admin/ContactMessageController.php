<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->query('category');
        if (! in_array($category, ['collaboration', 'issue', 'general'], true)) {
            $category = null;
        }

        $flaggedOnly = $request->boolean('flagged');

        $messages = ContactMessage::query()
            ->when($category, fn ($query) => $query->where('category', $category))
            ->when($flaggedOnly, fn ($query) => $query->where('is_flagged', true))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.contact-messages.index', [
            'title' => 'پیام‌های تماس',
            'messages' => $messages,
            'activeCategory' => $category,
            'activeFlagged' => $flaggedOnly,
        ]);
    }

    public function updateReadStatus(Request $request, int $contactMessage): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'is_read' => ['required', 'boolean'],
        ]);

        $message = ContactMessage::query()->findOrFail($contactMessage);
        $isRead = (bool) $validated['is_read'];
        $message->forceFill(['is_read' => $isRead])->save();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'is_read' => $isRead,
                'unread_count' => ContactMessage::query()->where('is_read', false)->count(),
                'message' => $isRead ? 'پیام خوانده‌شده علامت خورد.' : 'پیام خوانده‌نشده علامت خورد.',
            ]);
        }

        return back()->with('toast', [
            'type' => 'success',
            'title' => 'وضعیت پیام به‌روزرسانی شد',
            'message' => $isRead ? 'پیام خوانده‌شده علامت خورد.' : 'پیام خوانده‌نشده علامت خورد.',
        ]);
    }

    public function updateFlagStatus(Request $request, int $contactMessage): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'is_flagged' => ['required', 'boolean'],
        ]);

        $message = ContactMessage::query()->findOrFail($contactMessage);
        $isFlagged = (bool) $validated['is_flagged'];
        $message->forceFill(['is_flagged' => $isFlagged])->save();
        $statusMessage = $isFlagged ? 'پیام برای بازبینی بعدی نشان‌گذاری شد.' : 'نشان بازبینی پیام برداشته شد.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'is_flagged' => $isFlagged,
                'message' => $statusMessage,
            ]);
        }

        return back()->with('toast', [
            'type' => 'success',
            'title' => 'وضعیت بازبینی به‌روزرسانی شد',
            'message' => $statusMessage,
        ]);
    }
}
