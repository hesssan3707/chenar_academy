@extends('layouts.admin')

@section('title', $title ?? 'پیام‌های تماس')

@section('content')
    <section class="section">
        <div class="container">
            <div class="admin-page-header">
                <div class="admin-page-header__titles">
                    <h1 class="page-title">{{ $title ?? 'پیام‌های تماس' }}</h1>
                    <p class="page-subtitle">مشاهده پیام‌های ثبت‌شده در سه دسته‌بندی</p>
                </div>
            </div>

            <div class="panel" style="margin-bottom: 18px;">
                <div class="cluster">
                    <span class="field__label">دسته‌بندی</span>
                    <a class="btn btn--sm {{ ! $activeCategory ? 'btn--primary' : 'btn--ghost' }}"
                        href="{{ route('admin.contact-messages.index', ['flagged' => $activeFlagged ? 1 : null]) }}">همه</a>
                    <a class="btn btn--sm {{ $activeCategory === 'collaboration' ? 'btn--primary' : 'btn--ghost' }}"
                        href="{{ route('admin.contact-messages.index', ['category' => 'collaboration', 'flagged' => $activeFlagged ? 1 : null]) }}">درخواست همکاری</a>
                    <a class="btn btn--sm {{ $activeCategory === 'issue' ? 'btn--primary' : 'btn--ghost' }}"
                        href="{{ route('admin.contact-messages.index', ['category' => 'issue', 'flagged' => $activeFlagged ? 1 : null]) }}">گزارش مشکل</a>
                    <a class="btn btn--sm {{ $activeCategory === 'general' ? 'btn--primary' : 'btn--ghost' }}"
                        href="{{ route('admin.contact-messages.index', ['category' => 'general', 'flagged' => $activeFlagged ? 1 : null]) }}">پرسش یا پیام عمومی</a>
                </div>
                <div class="cluster" style="margin-top: 12px;">
                    <span class="field__label">وضعیت بازبینی</span>
                    <a class="btn btn--sm {{ ! $activeFlagged ? 'btn--primary' : 'btn--ghost' }}"
                        href="{{ route('admin.contact-messages.index', ['category' => $activeCategory]) }}">همه پیام‌ها</a>
                    <a class="btn btn--sm {{ $activeFlagged ? 'btn--primary' : 'btn--ghost' }}"
                        href="{{ route('admin.contact-messages.index', ['category' => $activeCategory, 'flagged' => 1]) }}">نشان‌گذاری‌شده</a>
                </div>
            </div>

            @if ($messages->isEmpty())
                <div class="panel max-w-md">
                    <p class="page-subtitle">پیامی برای نمایش وجود ندارد.</p>
                </div>
            @else
                <div class="table-wrap" data-contact-message-list data-flagged-only="{{ $activeFlagged ? '1' : '0' }}">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>نوع</th>
                                <th>نام</th>
                                <th>راه ارتباطی</th>
                                <th>پیام</th>
                                <th>تاریخ ثبت</th>
                                <th>مدیریت</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($messages as $message)
                                <tr data-contact-message-row data-is-read="{{ $message->is_read ? '1' : '0' }}"
                                    class="{{ $message->is_read ? 'contact-message-row--read' : 'contact-message-row--unread' }}">
                                    <td class="admin-nowrap">
                                        @php($categoryLabel = match ($message->category) {
                                            'collaboration' => 'درخواست همکاری',
                                            'issue' => 'گزارش مشکل',
                                            default => 'پرسش یا پیام عمومی',
                                        })
                                        <span class="badge {{ $message->category === 'collaboration' ? 'badge--brand' : '' }}">{{ $categoryLabel }}</span>
                                    </td>
                                    <td class="admin-min-w-180">{{ $message->name }}</td>
                                    <td class="admin-nowrap" dir="ltr">{{ $message->contact }}</td>
                                    <td class="admin-min-w-260">{{ \Illuminate\Support\Str::limit($message->message, 100, '...') }}</td>
                                    <td class="admin-nowrap">{{ $message->created_at ? jdate($message->created_at)->format('Y/m/d H:i') : '—' }}</td>
                                    <td class="admin-nowrap">
                                        <button class="btn btn--ghost btn--sm" type="button"
                                            data-contact-message-open
                                            data-read-url="{{ route('admin.contact-messages.read-status', $message->id) }}"
                                            data-is-read="{{ $message->is_read ? '1' : '0' }}">نمایش</button>
                                        <template data-contact-message-full>
                                            <span data-contact-message-sender-name>{{ $message->name }}</span>
                                            <span data-contact-message-sender-contact>{{ $message->contact }}</span>
                                            <span data-contact-message-text>{{ $message->message }}</span>
                                        </template>
                                        <form method="post" action="{{ route('admin.contact-messages.flag-status', $message->id) }}"
                                            class="inline-form" data-contact-message-flag-form>
                                            @csrf
                                            @method('patch')
                                            <input type="hidden" name="is_flagged" value="{{ $message->is_flagged ? '0' : '1' }}">
                                            <button class="btn btn--ghost btn--sm contact-message-flag {{ $message->is_flagged ? 'is-flagged' : '' }}"
                                                type="submit" data-contact-message-flag
                                                aria-label="{{ $message->is_flagged ? 'برداشتن نشان بازبینی' : 'نشان‌گذاری برای بازبینی' }}"
                                                title="{{ $message->is_flagged ? 'برداشتن نشان بازبینی' : 'نشان‌گذاری برای بازبینی' }}"
                                                aria-pressed="{{ $message->is_flagged ? 'true' : 'false' }}"
                                                data-is-flagged="{{ $message->is_flagged ? '1' : '0' }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                                    fill="{{ $message->is_flagged ? 'currentColor' : 'none' }}" stroke="currentColor"
                                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M6 4.75A1.75 1.75 0 0 1 7.75 3h8.5A1.75 1.75 0 0 1 18 4.75V21l-6-4-6 4V4.75Z"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="admin-pagination">
                    {{ $messages->links() }}
                </div>
            @endif
        </div>
    </section>

    <div class="admin-modal contact-message-modal" data-contact-message-modal hidden>
        <button type="button" class="admin-modal__backdrop" data-contact-message-close aria-label="بستن پیام"></button>
        <section class="admin-modal__panel" role="dialog" aria-modal="true" aria-label="جزئیات پیام">
            <header class="admin-modal__header">
                <span class="admin-modal__title">جزئیات پیام</span>
                <button class="btn btn--ghost btn--sm" type="button" data-contact-message-close aria-label="بستن">×</button>
            </header>
            <div class="contact-message-modal__sender">
                <div>
                    <span class="contact-message-modal__label">نام فرستنده</span>
                    <strong data-contact-message-sender-name></strong>
                </div>
                <div>
                    <span class="contact-message-modal__label">شماره تماس یا ایمیل</span>
                    <strong data-contact-message-sender-contact dir="ltr"></strong>
                </div>
            </div>
            <div class="contact-message-modal__body" data-contact-message-content></div>
        </section>
    </div>
@endsection
