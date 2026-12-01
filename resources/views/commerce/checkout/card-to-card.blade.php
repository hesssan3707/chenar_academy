@extends('layouts.spa')

@section('title', __('messages.card_to_card.title'))

@section('content')
    <div class="container container--wide c2c-shell">
        <div class="c2c-head">
            <h1 class="page-title">{{ __('messages.card_to_card.title') }}</h1>
        </div>

        @php($items = $items ?? collect())
        @php($cardToCardCards = $cardToCardCards ?? [])

        @if ($items->isEmpty())
            <div class="panel p-6 bg-white/5 rounded-xl border border-gray-700 max-w-md">
                <div class="stack stack--sm">
                    <p class="text-muted">سبد خرید شما خالی است.</p>
                    <div class="form-actions">
                        <a class="btn btn--primary" href="{{ route('products.index') }}">مشاهده محصولات</a>
                        <a class="btn btn--ghost" href="{{ route('checkout.index') }}">بازگشت</a>
                    </div>
                </div>
            </div>
        @else
            <div class="c2c-grid">
                <div class="panel c2c-panel">
                    <div class="stack stack--sm">
                        <div class="h4">{{ __('messages.card_to_card.instructions_title') }}</div>
                        <div class="text-muted">{{ __('messages.card_to_card.instructions') }}</div>
                    </div>

                    @if (count($cardToCardCards) > 0)
                        <section class="c2c-cards-section" aria-labelledby="c2c-cards-title">
                            <div class="c2c-section-heading">
                                <div>
                                    <h2 class="h4" id="c2c-cards-title">{{ __('messages.card_to_card.cards_title') }}</h2>
                                    <p class="text-muted">برای واریز، یکی از کارت‌های مقصد را انتخاب کنید.</p>
                                </div>
                                @if (count($cardToCardCards) > 1)
                                    <span class="c2c-card-count">{{ count($cardToCardCards) }} کارت</span>
                                @endif
                            </div>

                            <div class="c2c-cards-track" data-card-track aria-label="کارت‌های مقصد">
                                @foreach ($cardToCardCards as $card)
                                    @php($cardName = trim((string) ($card['name'] ?? '')))
                                    @php($cardNumber = preg_replace('/\D+/', '', (string) ($card['number'] ?? '')))
                                    @php($cardNumber = is_string($cardNumber) ? $cardNumber : '')
                                    @php($cardNumberFormatted = strlen($cardNumber) === 16 ? implode(' ', str_split($cardNumber, 4)) : $cardNumber)

                                    <article class="c2c-bank-card" data-card-slide="{{ $loop->index }}" role="group" aria-roledescription="اسلاید" aria-label="کارت {{ $loop->iteration }}">
                                        <div class="c2c-bank-card__top">
                                            <span class="c2c-bank-card__brand-mark" aria-hidden="true">
                                                <svg viewBox="0 0 32 32" fill="none"><path d="M4 12.5 16 6l12 6.5v2H4v-2ZM7 17h3v8H7v-8Zm7 0h4v8h-4v-8Zm8 0h3v8h-3v-8ZM4 27h24v2H4v-2Z" fill="currentColor"/></svg>
                                            </span>
                                            <span class="c2c-bank-card__label">{{ __('messages.card_to_card.bank_card') }}</span>
                                            <span class="c2c-bank-card__contactless" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none"><path d="M8.5 8.5a5 5 0 0 0 0 7m3-10a9 9 0 0 0 0 13m3-16a13 13 0 0 0 0 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                            </span>
                                        </div>

                                        <div class="c2c-bank-card__chip" aria-hidden="true"><span></span></div>

                                        <div class="c2c-bank-card__number-wrap">
                                            <span>{{ __('messages.card_to_card.card_number') }}</span>
                                            <div class="c2c-bank-card__number" dir="ltr">{{ $cardNumberFormatted }}</div>
                                        </div>

                                        <div class="c2c-bank-card__bottom">
                                            <div class="c2c-bank-card__owner">
                                                <span>{{ __('messages.card_to_card.account_holder') }}</span>
                                                <strong>{{ $cardName !== '' ? $cardName : '—' }}</strong>
                                            </div>
                                            <button class="c2c-copy-button" type="button" data-copy-trigger data-copy-text="{{ $cardNumber }}" aria-label="{{ __('messages.card_to_card.copy') }}">
                                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="8" y="8" width="11" height="12" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h2" stroke="currentColor" stroke-width="1.7"/></svg>
                                                <span data-copy-feedback>{{ __('messages.card_to_card.copy') }}</span>
                                            </button>
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                            @if (count($cardToCardCards) > 1)
                                <div class="c2c-card-dots" data-card-dots aria-label="انتخاب کارت">
                                    @foreach ($cardToCardCards as $card)
                                        <button type="button" data-card-dot="{{ $loop->index }}" aria-label="نمایش کارت {{ $loop->iteration }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"></button>
                                    @endforeach
                                </div>
                            @endif
                        </section>

                        <div class="stack stack--sm">
                            <div class="h4">{{ __('messages.card_to_card.receipt_title') }}</div>
                            <form method="post" action="{{ route('checkout.card-to-card.store') }}" enctype="multipart/form-data" class="stack stack--sm" data-receipt-form data-upload-error="{{ __('messages.card_to_card.upload_error') }}" data-file-too-large="{{ __('messages.card_to_card.file_too_large') }}" data-file-type-invalid="{{ __('messages.card_to_card.file_type_invalid') }}" data-submitting-label="{{ __('messages.card_to_card.submitting') }}" data-copy-label="{{ __('messages.card_to_card.copy') }}" data-copied-label="{{ __('messages.card_to_card.copied') }}" data-copy-failed-label="{{ __('messages.card_to_card.copy_failed') }}">
                                @csrf

                                <div class="receipt-upload-wrap" data-required-error="{{ __('messages.card_to_card.receipt_required') }}">
                                    <div class="receipt-upload" data-receipt-dropzone>
                                        <input id="receipt" class="receipt-upload__input" type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-receipt-input aria-label="{{ __('messages.card_to_card.receipt_label') }}" aria-describedby="receipt-hint">
                                        <div class="receipt-upload__icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14.5v4A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        </div>
                                        <div class="receipt-upload__copy">
                                            <span class="receipt-upload__title">{{ __('messages.card_to_card.receipt_pick') }}</span>
                                            <span class="receipt-upload__hint" id="receipt-hint">{{ __('messages.card_to_card.receipt_formats') }}</span>
                                        </div>
                                    </div>

                                    <div class="receipt-preview" data-receipt-preview hidden>
                                        <div class="receipt-preview__visual">
                                            <img data-receipt-image alt="پیش‌نمایش رسید پرداخت" hidden>
                                        </div>
                                        <div class="receipt-preview__details">
                                            <strong data-receipt-name></strong>
                                            <span data-receipt-size></span>
                                        </div>
                                        <button class="receipt-preview__remove" type="button" data-receipt-remove aria-label="{{ __('messages.card_to_card.receipt_remove') }}">{{ __('messages.card_to_card.receipt_remove') }}</button>
                                    </div>
                                </div>

                                @error('receipt')
                                    <div class="field__error" data-receipt-error role="alert">{{ $message }}</div>
                                @else
                                    <div class="field__error" data-receipt-error role="alert" hidden></div>
                                @enderror

                                <div class="receipt-progress" data-upload-progress hidden aria-live="polite">
                                    <div class="receipt-progress__label"><span data-upload-status>{{ __('messages.card_to_card.submitting') }}</span><span data-upload-percent>۰٪</span></div>
                                    <div class="receipt-progress__track"><span data-upload-bar></span></div>
                                </div>

                                <div class="stack stack--sm">
                                    <button class="btn btn--primary w-full receipt-submit" type="submit" data-receipt-submit>
                                        <span data-submit-label>{{ __('messages.card_to_card.submit') }}</span>
                                        <span class="receipt-submit__spinner" data-submit-spinner hidden aria-hidden="true"></span>
                                    </button>
                                    <a class="btn btn--ghost w-full" href="{{ route('checkout.index') }}">بازگشت</a>
                                </div>
                            </form>
                        </div>
                    @else
                        <div class="c2c-card-empty" role="status">
                            <span class="c2c-card-empty__icon" aria-hidden="true">!</span>
                            <div>
                                <strong>اطلاعات کارت در دسترس نیست</strong>
                                <p>{{ __('messages.card_to_card.card_unavailable') }}</p>
                                <a class="btn btn--ghost btn--sm" href="{{ route('checkout.index') }}">بازگشت به پرداخت</a>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="panel c2c-panel c2c-panel--summary">
                    <div class="checkout-panel__head">
                        <div class="h4">فاکتور نهایی</div>
                    </div>

                    <div class="checkout-summary">
                        <div class="checkout-kv">
                            <div class="text-muted">جمع سبد خرید</div>
                            <div>
                                <span class="price" dir="ltr">{{ number_format($subtotal ?? 0) }}</span>
                                <span class="price__unit">{{ $currencyUnit ?? 'تومان' }}</span>
                            </div>
                        </div>

                        <div class="checkout-kv checkout-kv--discount">
                            <div>تخفیف</div>
                            <div>
                                <span class="price" dir="ltr">{{ number_format($discountAmount ?? 0) }}</span>
                                <span class="price__unit">{{ $currencyUnit ?? 'تومان' }}</span>
                            </div>
                        </div>

                        @if ((int) ($taxPercent ?? 0) > 0)
                            <div class="checkout-kv">
                                <div class="text-muted">مالیات (<span dir="ltr">{{ (int) ($taxPercent ?? 0) }}٪</span>)</div>
                                <div>
                                    <span class="price" dir="ltr">{{ number_format($taxAmount ?? 0) }}</span>
                                    <span class="price__unit">{{ $currencyUnit ?? 'تومان' }}</span>
                                </div>
                            </div>
                        @endif

                        <div class="checkout-divider"></div>

                        <div class="checkout-payable">
                            <div class="checkout-payable__label">مبلغ قابل پرداخت</div>
                            <div class="checkout-payable__value">
                                <span class="price" dir="ltr">{{ number_format($payableAmount ?? 0) }}</span>
                                <span class="price__unit">{{ $currencyUnit ?? 'تومان' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

@endsection
