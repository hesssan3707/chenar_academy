import './bootstrap';
import '@majidh1/jalalidatepicker/dist/jalalidatepicker.min.css';
import '@majidh1/jalalidatepicker/dist/jalalidatepicker.min.js';
import './spa.js';
import { initCardToCardPage } from './card-to-card.js';

document.addEventListener('DOMContentLoaded', () => {
    initApp();
});

// Expose initApp so SPA can call it
window.initApp = function() {
    const toggleButton = document.querySelector('[data-nav-toggle]');
    const header = document.querySelector('.site-header');

    if (toggleButton && header) {
        toggleButton.addEventListener('click', () => {
            header.classList.toggle('is-open');
        });
    }

    initLoginUi();
    initPasswordToggles();
    initPasswordPolicyUi();
    initOtpSenders();
    initAjaxAuthForms();
    initAdminMobileSidebarUi();
    initAdminUploadUi();
    initAdminVideoSourceUi();
    initAdminCourseLessonUi();
    initAdminConfirmModalUi();
    initAdminCategoryFormUi();
    initAdminSettingsTabsUi();
    initAdminWysiwygUi();
    initAdminBulkDiscountUi();
    initAdminCouponFormUi();
    initContactFormUi();
    initAdminContactMessagesUi();
    initAdminProductInitialSelectsUi();
    initAdminMediaPreviewUi();
    initHomeRowsAutoHideUi();
    initCategoryTapPreviewUi();
    initHorizontalWheelScrollUi();
    initCatalogInstitutionWheelUi();
    initProductDetailTabsUi();
    initProductVideoPlayerUi();
    initCourseLessonPlayerUi();
    initProductsAllUi();
    initCheckoutCouponUi();
    initCardToCardPage();
    initProductCardMarquees();

    const surveyModal = document.querySelector('[data-survey-modal]');
    if (surveyModal && !window.__surveyModalShown) {
        const optedOut = (() => {
            try {
                return window.localStorage && window.localStorage.getItem('survey_opt_out') === '1';
            } catch (e) {
                return false;
            }
        })();

        window.__surveyModalShown = true;
        if (optedOut) {
            surveyModal.hidden = true;
        } else {
            surveyModal.hidden = false;
        }

        const close = () => {
            surveyModal.hidden = true;
        };

        if (surveyModal.dataset.surveyBound !== '1') {
            surveyModal.dataset.surveyBound = '1';

            surveyModal.querySelectorAll('[data-survey-close]').forEach((node) => {
                node.addEventListener('click', close);
            });

            surveyModal.querySelectorAll('[data-survey-optout]').forEach((node) => {
                node.addEventListener('click', () => {
                    try {
                        if (window.localStorage) {
                            window.localStorage.setItem('survey_opt_out', '1');
                        }
                    } catch (e) {}
                    close();
                });
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !surveyModal.hidden) {
                    close();
                }
            });
        }

    }

    if (window.jalaliDatepicker) {
        window.jalaliDatepicker.startWatch({
            time: true,
            hasSecond: false,
            persianDigits: true,
            separatorChars: { date: '/', between: ' ', time: ':' },
        });
    }
};

function initContactFormUi() {
    document.querySelectorAll('[data-contact-category]').forEach((categoryInput) => {
        const form = categoryInput.closest('form');
        if (!form || categoryInput.dataset.contactCategoryBound === '1') {
            return;
        }

        categoryInput.dataset.contactCategoryBound = '1';

        const contactLabel = form.querySelector('[data-contact-label]');
        const contactInput = form.querySelector('[data-contact-value]');
        const messageInput = form.querySelector('[data-contact-message]');

        const update = () => {
            const isCollaboration = categoryInput.value === 'collaboration';
            if (contactLabel) contactLabel.textContent = isCollaboration ? 'شماره تماس' : 'شماره تماس یا ایمیل';
            if (messageInput) {
                messageInput.placeholder = isCollaboration
                    ? messageInput.dataset.collaborationPlaceholder
                    : messageInput.dataset.defaultPlaceholder;
            }
            if (contactInput) {
                if (isCollaboration) {
                    contactInput.setAttribute('inputmode', 'tel');
                    contactInput.setAttribute('placeholder', 'شماره تماس شما');
                } else {
                    contactInput.removeAttribute('inputmode');
                    contactInput.setAttribute('placeholder', 'شماره تماس یا نشانی ایمیل شما');
                }
            }
        };

        categoryInput.addEventListener('change', update);
        update();
    });
}

function initAdminContactMessagesUi() {
    const modal = document.querySelector('[data-contact-message-modal]');
    if (!(modal instanceof HTMLElement) || modal.dataset.boundContactMessages === '1') {
        return;
    }

    modal.dataset.boundContactMessages = '1';

    const messageContent = modal.querySelector('[data-contact-message-content]');
    const senderName = modal.querySelector('[data-contact-message-sender-name]');
    const senderContact = modal.querySelector('[data-contact-message-sender-contact]');
    const closeButton = modal.querySelector('[data-contact-message-close]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let activeViewButton = null;

    const notify = (type, message) => {
        if (typeof window.showToast === 'function') {
            window.showToast({ type, title: type === 'success' ? 'انجام شد' : 'خطا', message });
        }
    };

    const updateUnreadMessagesBadge = (count) => {
        const badge = document.querySelector('[data-unread-contact-messages-badge]');
        if (!(badge instanceof HTMLElement) || !Number.isInteger(count) || count < 0) return;

        badge.textContent = String(count);
        badge.hidden = count === 0;
    };

    const responseMessage = (data, fallback) => {
        const firstValidationError = data?.errors
            ? Object.values(data.errors).flat().find((message) => typeof message === 'string')
            : null;
        return firstValidationError || data?.message || fallback;
    };

    const sendPatch = async (url, payload) => {
        let response;
        try {
            response = await fetch(url, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });
        } catch (error) {
            console.error('Contact message request failed:', error);
            notify('danger', 'ارتباط با سرور برقرار نشد. لطفاً دوباره تلاش کنید.');
            return null;
        }

        let data;
        try {
            data = await response.json();
        } catch (error) {
            console.error('Contact message response was not valid JSON:', error);
            notify('danger', `پاسخ سرور قابل پردازش نیست (کد ${response.status}).`);
            return null;
        }

        if (!response.ok || data?.ok !== true) {
            notify('danger', responseMessage(data, `درخواست با خطای سرور مواجه شد (کد ${response.status}).`));
            return null;
        }

        if (typeof data.unread_count === 'number') {
            updateUnreadMessagesBadge(data.unread_count);
        }

        return data;
    };

    const updateReadAppearance = (button) => {
        const row = button.closest('[data-contact-message-row]');
        if (!row) return;

        row.dataset.isRead = '1';
        row.classList.remove('contact-message-row--unread');
        row.classList.add('contact-message-row--read');
        button.dataset.isRead = '1';
    };

    const closeModal = async () => {
        modal.hidden = true;
        document.body.classList.remove('has-modal');

        const button = activeViewButton;
        activeViewButton = null;

        if (button && button.dataset.isRead !== '1') {
            const result = await sendPatch(button.dataset.readUrl, { is_read: true });
            if (result?.is_read === true) {
                updateReadAppearance(button);
            }
        }

        if (button instanceof HTMLElement) button.focus();
    };

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        const openButton = target.closest('[data-contact-message-open]');
        if (openButton instanceof HTMLButtonElement) {
            activeViewButton = openButton;
            const fullMessage = openButton.closest('[data-contact-message-row]')?.querySelector('[data-contact-message-full]');
            const details = fullMessage?.content;
            if (senderName) senderName.textContent = details?.querySelector('[data-contact-message-sender-name]')?.textContent || '';
            if (senderContact) senderContact.textContent = details?.querySelector('[data-contact-message-sender-contact]')?.textContent || '';
            if (messageContent) messageContent.textContent = details?.querySelector('[data-contact-message-text]')?.textContent || '';
            modal.hidden = false;
            document.body.classList.add('has-modal');
            if (closeButton instanceof HTMLElement) closeButton.focus();
            return;
        }

        if (target.closest('[data-contact-message-close]') && !modal.hidden) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });

    document.addEventListener('click', async (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;
        const button = target.closest('[data-contact-message-flag]');
        if (!(button instanceof HTMLButtonElement)) return;

        event.preventDefault();
        event.stopImmediatePropagation();

        const control = button.closest('[data-contact-message-flag-control]');
        if (!(control instanceof HTMLElement)) return;
        if (control.dataset.flagSubmitting === '1') return;

        const input = control.querySelector('input[name="is_flagged"]');
        if (!(input instanceof HTMLInputElement)) return;

        control.dataset.flagSubmitting = '1';
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        try {
            const result = await sendPatch(control.dataset.action || '', { is_flagged: input.value === '1' });
            if (result && typeof result.is_flagged === 'boolean') {
                const isFlagged = result.is_flagged;
                button.dataset.isFlagged = isFlagged ? '1' : '0';
                button.setAttribute('aria-pressed', isFlagged ? 'true' : 'false');
                const label = isFlagged ? 'برداشتن نشان بازبینی' : 'نشان‌گذاری برای بازبینی';
                button.setAttribute('aria-label', label);
                button.title = label;
                button.classList.toggle('is-flagged', isFlagged);
                const icon = button.querySelector('svg');
                if (icon) icon.setAttribute('fill', isFlagged ? 'currentColor' : 'none');
                input.value = isFlagged ? '0' : '1';
                notify('success', result.message || 'وضعیت بازبینی به‌روزرسانی شد.');

                const row = button.closest('[data-contact-message-row]');
                const list = button.closest('[data-contact-message-list]');
                if (!isFlagged && list?.dataset.flaggedOnly === '1' && row) {
                    const tableBody = row.closest('tbody');
                    row.remove();
                    if (tableBody && !tableBody.querySelector('tr')) {
                        const container = list.parentElement;
                        const pagination = container?.querySelector('.admin-pagination');
                        list.remove();
                        if (container) {
                            const emptyState = document.createElement('div');
                            emptyState.className = 'panel max-w-md';
                            const hasOtherPages = Boolean(pagination?.querySelector('a'));
                            emptyState.textContent = hasOtherPages
                                ? 'در این صفحه پیامی برای نمایش وجود ندارد.'
                                : 'پیامی برای نمایش وجود ندارد.';
                            if (pagination) {
                                pagination.before(emptyState);
                                if (!hasOtherPages) pagination.remove();
                            } else {
                                container.append(emptyState);
                            }
                        }
                    }
                }
            }
        } finally {
            delete control.dataset.flagSubmitting;
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    }, true);
}

function initAdminBulkDiscountUi() {
    if (!isAdminTheme()) {
        return;
    }

    document.querySelectorAll('form[data-discount-unit-form]').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const typeSelect = form.querySelector('select[name="discount_type"]');
        const unitNode = form.querySelector('[data-discount-unit]');
        if (!(typeSelect instanceof HTMLSelectElement) || !(unitNode instanceof HTMLElement)) {
            return;
        }

        if (typeSelect.dataset.boundDiscountUnit === '1') {
            return;
        }
        typeSelect.dataset.boundDiscountUnit = '1';

        const currencyUnit = form.getAttribute('data-currency-unit') || '';

        const sync = () => {
            const typeValue = String(typeSelect.value || '');
            unitNode.textContent = typeValue === 'percent' ? '٪' : currencyUnit;
        };

        typeSelect.addEventListener('change', sync);
        sync();
    });
}

function initAdminCouponFormUi() {
    if (!isAdminTheme()) {
        return;
    }

    const form = document.querySelector('#coupon-form');
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const codeInput = form.querySelector('[data-coupon-code-input]');
    if (codeInput instanceof HTMLInputElement) {
        const normalize = () => {
            const raw = String(codeInput.value || '');
            const upper = raw.toUpperCase();
            const cleaned = upper.replace(/[^A-Z0-9]/g, '').slice(0, 8);
            if (cleaned !== raw) {
                codeInput.value = cleaned;
            }
        };

        codeInput.addEventListener('input', normalize);
        normalize();
    }

    const generateButton = form.querySelector('[data-generate-coupon-code]');
    if (generateButton instanceof HTMLButtonElement && codeInput instanceof HTMLInputElement) {
        const letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        const numbers = '23456789';
        const all = letters + numbers;

        const randInt = (max) => {
            if (max <= 0) {
                return 0;
            }

            if (window.crypto && window.crypto.getRandomValues) {
                const buf = new Uint32Array(1);
                window.crypto.getRandomValues(buf);
                return Number(buf[0] % max);
            }

            return Math.floor(Math.random() * max);
        };

        const shuffle = (arr) => {
            for (let i = arr.length - 1; i > 0; i--) {
                const j = randInt(i + 1);
                const t = arr[i];
                arr[i] = arr[j];
                arr[j] = t;
            }
            return arr;
        };

        const generate = () => {
            const length = 8;
            const chars = [letters[randInt(letters.length)], numbers[randInt(numbers.length)]];

            while (chars.length < length) {
                chars.push(all[randInt(all.length)]);
            }

            return shuffle(chars).join('');
        };

        generateButton.addEventListener('click', () => {
            codeInput.value = generate();
            codeInput.dispatchEvent(new Event('input', { bubbles: true }));
            codeInput.focus();
        });
    }

    const allProducts = form.querySelector('[data-coupon-all-products]');
    const productsSelect = form.querySelector('[data-coupon-products]');
    if (allProducts instanceof HTMLInputElement && productsSelect instanceof HTMLSelectElement) {
        const sync = () => {
            const isAll = !!allProducts.checked;
            productsSelect.disabled = isAll;
        };
        allProducts.addEventListener('change', sync);
        sync();
    }
}

function initAdminMobileSidebarUi() {
    if (!isAdminTheme()) {
        return;
    }

    if (window.__adminMobileSidebarBound) {
        return;
    }
    window.__adminMobileSidebarBound = true;

    const toggle = document.querySelector('#admin-nav-toggle');
    if (!(toggle instanceof HTMLInputElement)) {
        return;
    }

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const link = target.closest('.admin-sidebar .admin-menu__link');
        if (!(link instanceof HTMLAnchorElement)) {
            return;
        }

        if (!toggle.checked) {
            return;
        }

        toggle.checked = false;
    });
}

function initCheckoutCouponUi() {
    const form = document.querySelector('[data-checkout-coupon-form]');
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    if (form.dataset.checkoutCouponBound === '1') {
        return;
    }
    form.dataset.checkoutCouponBound = '1';

    const panel = document.querySelector('[data-checkout-coupon-panel]');
    const submitBtn = form.querySelector('[data-checkout-coupon-submit]');
    const messageEl = form.querySelector('[data-checkout-coupon-message]');
    const input = form.querySelector('[data-checkout-coupon-input]');

    const formatNumber = (value) => {
        const n = Number(value || 0);
        if (!Number.isFinite(n)) {
            return '0';
        }
        return new Intl.NumberFormat('en-US').format(Math.trunc(n));
    };

    const setLoading = (isLoading) => {
        if (panel instanceof HTMLElement) {
            panel.classList.toggle('panel-main-is-loading', !!isLoading);
        }
        if (submitBtn instanceof HTMLButtonElement) {
            submitBtn.disabled = !!isLoading;
        }
    };

    const setMessage = (text, type) => {
        if (!(messageEl instanceof HTMLElement)) {
            return;
        }
        const t = String(text || '').trim();
        messageEl.hidden = t === '';
        messageEl.textContent = t;
        messageEl.classList.toggle('field__error', type === 'error');
        messageEl.classList.toggle('field__hint', type !== 'error');
    };

    const syncInvoice = (data) => {
        const discountEl = document.querySelector('[data-checkout-discount]');
        const payableEl = document.querySelector('[data-checkout-payable]');
        const taxEl = document.querySelector('[data-checkout-tax]');

        if (discountEl instanceof HTMLElement) {
            discountEl.textContent = formatNumber(data?.discountAmount);
        }
        if (payableEl instanceof HTMLElement) {
            payableEl.textContent = formatNumber(data?.payableAmount);
        }
        if (taxEl instanceof HTMLElement) {
            taxEl.textContent = formatNumber(data?.taxAmount);
        }
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        setMessage('', 'info');
        setLoading(true);

        try {
            const body = new FormData(form);
            let response;
            try {
                response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                    body,
                });
            } catch (error) {
                console.error('Coupon request failed before a response was received:', error);
                setMessage('ارتباط با سرور برقرار نشد. دوباره تلاش کنید.', 'error');
                return;
            }

            let data;
            try {
                data = await response.json();
            } catch (error) {
                console.error('Coupon response was not valid JSON:', error);
                setMessage(`پاسخ سرور قابل پردازش نیست (کد ${response.status}).`, 'error');
                return;
            }

            if (!response.ok || data?.ok !== true) {
                const message = data?.message || `درخواست با خطای سرور مواجه شد (کد ${response.status}).`;
                try {
                    syncInvoice(data);
                } catch (error) {
                    console.error('Could not update invoice after coupon error:', error);
                }
                setMessage(message, 'error');
                return;
            }

            try {
                syncInvoice(data);
                if (input instanceof HTMLInputElement && typeof data.couponCode === 'string') {
                    input.value = data.couponCode;
                }
                setMessage(data.message || '', data.type === 'error' ? 'error' : 'success');
            } catch (error) {
                console.error('Coupon operation succeeded but the checkout view could not be updated:', error);
                setMessage('کد تخفیف پردازش شد، اما نمایش فاکتور به‌روزرسانی نشد. صفحه را بازخوانی کنید.', 'error');
            }
        } finally {
            setLoading(false);
        }
    });
}

function initHomeRowsAutoHideUi() {
    if (typeof window.__homeRowsAutoHideCleanup === 'function') {
        window.__homeRowsAutoHideCleanup();
        window.__homeRowsAutoHideCleanup = null;
    }

    const rows = document.querySelector('[data-home-rows]');
    if (!rows) {
        return;
    }

    const idleMs = 12_000;
    let idleTimer = null;
    const scrollers = Array.from(rows.querySelectorAll('.h-scroll-container')).filter((node) => node instanceof HTMLElement);
    const passiveOpts = { passive: true };

    const hide = () => {
        rows.classList.add('is-hidden');
    };

    const show = () => {
        rows.classList.remove('is-hidden');
    };

    const reset = () => {
        show();
        if (idleTimer) {
            clearTimeout(idleTimer);
        }
        idleTimer = setTimeout(hide, idleMs);
    };

    const onActivity = () => {
        reset();
    };

    const windowEvents = ['mousemove', 'pointermove', 'touchstart', 'touchmove', 'keydown', 'scroll', 'wheel', 'mousedown', 'click'];
    windowEvents.forEach((eventName) => {
        window.addEventListener(eventName, onActivity, passiveOpts);
    });

    const scrollerEvents = ['scroll', 'touchstart', 'touchmove', 'pointerdown', 'pointermove', 'wheel'];
    scrollers.forEach((scroller) => {
        scrollerEvents.forEach((eventName) => {
            scroller.addEventListener(eventName, onActivity, passiveOpts);
        });
    });

    reset();

    window.__homeRowsAutoHideCleanup = () => {
        if (idleTimer) {
            clearTimeout(idleTimer);
        }
        windowEvents.forEach((eventName) => {
            window.removeEventListener(eventName, onActivity, passiveOpts);
        });
        scrollers.forEach((scroller) => {
            scrollerEvents.forEach((eventName) => {
                scroller.removeEventListener(eventName, onActivity, passiveOpts);
            });
        });
    };
}

function initCategoryTapPreviewUi() {
    if (typeof window.__categoryTapPreviewCleanup === 'function') {
        window.__categoryTapPreviewCleanup();
        window.__categoryTapPreviewCleanup = null;
    }

    const supportsHover = (() => {
        try {
            return window.matchMedia && window.matchMedia('(hover: hover)').matches;
        } catch (e) {
            return true;
        }
    })();

    if (supportsHover) {
        return;
    }

    const clearPeek = () => {
        document.querySelectorAll('a.card-category.is-peek').forEach((node) => {
            node.classList.remove('is-peek');
        });
    };

    const onClickCapture = (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const link = target.closest('a.card-category');
        if (!(link instanceof HTMLAnchorElement)) {
            clearPeek();
            return;
        }

        if (!link.querySelector('.card-category__overlay') && !link.querySelector('.info')) {
            return;
        }

        if (link.classList.contains('is-peek')) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        clearPeek();
        link.classList.add('is-peek');
    };

    document.addEventListener('click', onClickCapture, true);

    window.__categoryTapPreviewCleanup = () => {
        clearPeek();
        document.removeEventListener('click', onClickCapture, true);
    };
}

function initHorizontalWheelScrollUi() {
    const containers = Array.from(document.querySelectorAll('.h-scroll-container')).filter((node) => node instanceof HTMLElement);
    if (containers.length === 0) {
        return;
    }

    containers.forEach((container) => {
        if (container.dataset.hWheelBound === '1') {
            return;
        }
        container.dataset.hWheelBound = '1';

        container.addEventListener('wheel', (event) => {
            if (event.defaultPrevented) {
                return;
            }

            if (container.scrollWidth <= container.clientWidth + 1) {
                return;
            }

            const absX = Math.abs(event.deltaX);
            const absY = Math.abs(event.deltaY);
            if (absY === 0 || absY <= absX) {
                return;
            }

            let delta = event.deltaY;
            if (event.deltaMode === 1) {
                delta *= 16;
            } else if (event.deltaMode === 2) {
                delta *= window.innerHeight;
            }

            event.preventDefault();
            container.scrollBy({ left: delta, top: 0, behavior: 'auto' });
        }, { passive: false });
    });
}

function initCatalogInstitutionWheelUi() {
    const widgets = Array.from(document.querySelectorAll('[data-uni-wheel]')).filter((node) => node instanceof HTMLElement);
    if (widgets.length === 0) {
        return;
    }

    const pulseSwitchHint = (widget) => {
        const nextButton = widget.querySelector('[data-uni-wheel-next]');
        const prevButton = widget.querySelector('[data-uni-wheel-prev]');
        const button = nextButton instanceof HTMLElement && !nextButton.hidden ? nextButton : prevButton;
        if (!(button instanceof HTMLElement)) {
            return;
        }

        window.requestAnimationFrame(() => {
            button.classList.remove('uni-wheel-switch--pulse');
            void button.offsetWidth;
            button.classList.add('uni-wheel-switch--pulse');
        });
    };

    widgets.forEach((widget) => {
        if (widget.dataset.uniWheelBound === '1') {
            pulseSwitchHint(widget);
            return;
        }
        widget.dataset.uniWheelBound = '1';

        const viewport = widget.querySelector('[data-uni-wheel-viewport]');
        const track = widget.querySelector('[data-uni-wheel-track]');
        const slides = Array.from(widget.querySelectorAll('[data-uni-wheel-slide]')).filter((node) => node instanceof HTMLElement);
        if (!(viewport instanceof HTMLElement) || !(track instanceof HTMLElement) || slides.length === 0) {
            return;
        }

        const prevButton = widget.querySelector('[data-uni-wheel-prev]');
        const nextButton = widget.querySelector('[data-uni-wheel-next]');
        const prevLabel = widget.querySelector('[data-uni-wheel-prev-label]');
        const nextLabel = widget.querySelector('[data-uni-wheel-next-label]');

        if (slides.length <= 1) {
            if (prevButton instanceof HTMLElement) {
                prevButton.style.display = 'none';
            }
            if (nextButton instanceof HTMLElement) {
                nextButton.style.display = 'none';
            }
            return;
        }

        widget.style.position = widget.style.position || 'relative';
        viewport.style.overflow = 'hidden';
        viewport.style.position = 'relative';
        track.style.willChange = 'transform';
        track.style.transition = 'transform 480ms cubic-bezier(0.22, 1, 0.36, 1)';

        let slideHeight = 0;
        const savedWheelIndex = Number(window.history.state?.chenarUniWheelIndex ?? 0);
        let activeIndex = Number.isFinite(savedWheelIndex) ? savedWheelIndex : 0;
        let wheelLockUntil = 0;
        const clampIndex = (index) => {
            const count = slides.length;
            if (count <= 0) {
                return 0;
            }
            let i = Number(index || 0);
            if (!Number.isFinite(i)) {
                i = 0;
            }
            return Math.max(0, Math.min(count - 1, i));
        };

        const measure = () => {
            slides.forEach((slide) => {
                slide.style.height = 'auto';
            });
            const heights = slides.map((s) => Math.ceil(s.getBoundingClientRect().height));
            slideHeight = Math.max(1, ...heights, 1);
            viewport.style.paddingTop = '0';
            viewport.style.paddingBottom = '0';
            viewport.style.height = `${slideHeight}px`;

            slides.forEach((slide) => {
                slide.style.height = `${slideHeight}px`;
                slide.style.boxSizing = 'border-box';
                slide.style.display = 'flex';
                slide.style.flexDirection = 'column';
                slide.style.justifyContent = 'flex-start';
                slide.style.transition = 'opacity 480ms cubic-bezier(0.22, 1, 0.36, 1), transform 480ms cubic-bezier(0.22, 1, 0.36, 1)';
            });
        };

        const render = () => {
            activeIndex = clampIndex(activeIndex);
            const offset = -activeIndex * slideHeight;
            track.style.transform = `translate3d(0, ${offset}px, 0)`;

            slides.forEach((slide, index) => {
                const distance = Math.min(2, Math.abs(index - activeIndex));
                const isActive = index === activeIndex;
                slide.style.opacity = isActive ? '1' : '0';
                slide.style.transform = isActive ? 'scale(1)' : distance === 1 ? 'scale(0.985)' : 'scale(0.97)';
                slide.style.visibility = isActive ? 'visible' : 'hidden';
                slide.style.pointerEvents = isActive ? 'auto' : 'none';
                slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
            });

            const hasPrev = activeIndex > 0;
            const hasNext = activeIndex < slides.length - 1;
            const prevIndex = activeIndex - 1;
            const nextIndex = activeIndex + 1;
            const prevTitle = hasPrev ? String(slides[prevIndex]?.dataset?.uniWheelTitle || '').trim() : '';
            const nextTitle = hasNext ? String(slides[nextIndex]?.dataset?.uniWheelTitle || '').trim() : '';

            if (prevButton instanceof HTMLElement) {
                prevButton.hidden = !hasPrev;
            }
            if (nextButton instanceof HTMLElement) {
                nextButton.hidden = !hasNext;
            }

            if (prevLabel instanceof HTMLElement) {
                prevLabel.textContent = prevTitle !== '' ? prevTitle : '';
            }
            if (nextLabel instanceof HTMLElement) {
                nextLabel.textContent = nextTitle !== '' ? nextTitle : '';
            }
        };

        const go = (direction) => {
            const nextIndex = clampIndex(activeIndex + direction);
            if (nextIndex === activeIndex) {
                return;
            }
            activeIndex = nextIndex;
            render();
            const state = window.history.state && typeof window.history.state === 'object'
                ? window.history.state
                : {};
            window.history.replaceState({ ...state, chenarUniWheelIndex: activeIndex }, '', window.location.href);
        };

        const onWheel = (event) => {
            const now = Date.now();
            if (now < wheelLockUntil) {
                return;
            }

            const target = event.target;
            if (target instanceof Element && target.closest('.h-scroll-container')) {
                return;
            }

            const absX = Math.abs(event.deltaX);
            const absY = Math.abs(event.deltaY);
            if (absY === 0 || absY <= absX) {
                return;
            }

            const direction = event.deltaY > 0 ? 1 : -1;
            if ((direction < 0 && activeIndex <= 0) || (direction > 0 && activeIndex >= slides.length - 1)) {
                return;
            }

            event.preventDefault();
            wheelLockUntil = now + 480;
            go(direction);
        };

        viewport.addEventListener('wheel', onWheel, { passive: false });

        if (prevButton instanceof HTMLButtonElement) {
            prevButton.addEventListener('click', () => go(-1));
        }
        if (nextButton instanceof HTMLButtonElement) {
            nextButton.addEventListener('click', () => go(1));
        }

        const onResize = () => {
            const prevHeight = slideHeight;
            measure();
            if (slideHeight !== prevHeight) {
                render();
            }
        };

        window.addEventListener('resize', onResize, { passive: true });
        measure();
        render();
        pulseSwitchHint(widget);

        const scheduleMeasure = () => window.requestAnimationFrame(onResize);
        slides.forEach((slide) => {
            slide.querySelectorAll('img').forEach((image) => {
                if (image instanceof HTMLImageElement && !image.complete) {
                    image.addEventListener('load', scheduleMeasure, { once: true });
                    image.addEventListener('error', scheduleMeasure, { once: true });
                }
            });
        });
        if (document.fonts?.ready) {
            document.fonts.ready.then(scheduleMeasure);
        }
        window.addEventListener('load', scheduleMeasure, { once: true, passive: true });

        if (typeof ResizeObserver === 'function') {
            const observer = new ResizeObserver(() => onResize());
            observer.observe(viewport);
            slides.forEach((slide) => observer.observe(slide));
        } else {
            setTimeout(onResize, 0);
            setTimeout(onResize, 350);
            window.addEventListener('load', onResize, { once: true, passive: true });
        }
    });
}

function initProductDetailTabsUi() {
    const containers = Array.from(document.querySelectorAll('[data-detail-tabs]')).filter((node) => node instanceof HTMLElement);
    if (containers.length === 0) {
        return;
    }

    const mobileQuery = (() => {
        try {
            return window.matchMedia('(max-width: 900px)');
        } catch (e) {
            return null;
        }
    })();

    containers.forEach((container) => {
        if (container.dataset.detailTabsBound === '1') {
            return;
        }
        container.dataset.detailTabsBound = '1';

        const root = container.parentElement;
        if (!root) {
            return;
        }

        const tabs = Array.from(container.querySelectorAll('[data-detail-tab]')).filter((node) => node instanceof HTMLButtonElement);
        const panels = Array.from(root.querySelectorAll('[data-detail-panel]')).filter((node) => node instanceof HTMLElement);
        if (tabs.length === 0 || panels.length === 0) {
            return;
        }

        const firstValue = String(tabs[0].dataset.detailTab || '');
        const validValues = new Set(tabs.map((tab) => String(tab.dataset.detailTab || '')).filter((value) => value !== ''));

        const setActive = (value) => {
            const targetValue = validValues.has(String(value)) ? String(value) : firstValue;

            tabs.forEach((tab) => {
                const tabValue = String(tab.dataset.detailTab || '');
                const isActive = tabValue === targetValue;
                tab.classList.toggle('is-active', isActive);
                tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
                tab.toggleAttribute('tabindex', !isActive);
                if (!isActive) {
                    tab.setAttribute('tabindex', '-1');
                }
            });

            const shouldHide = mobileQuery ? mobileQuery.matches : window.innerWidth <= 900;

            panels.forEach((panel) => {
                const panelValue = String(panel.dataset.detailPanel || '');
                const isPanelActive = panelValue === targetValue;
                if (shouldHide) {
                    panel.hidden = !isPanelActive;
                } else {
                    panel.hidden = false;
                }
            });
        };

        const onClick = (event) => {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }

            const button = target.closest('[data-detail-tab]');
            if (!(button instanceof HTMLButtonElement)) {
                return;
            }

            setActive(button.dataset.detailTab || firstValue);
        };

        root.addEventListener('click', onClick);

        const onLayoutChange = () => {
            const active = tabs.find((tab) => tab.classList.contains('is-active'));
            setActive(active?.dataset.detailTab || firstValue);
        };

        if (mobileQuery) {
            if (typeof mobileQuery.addEventListener === 'function') {
                mobileQuery.addEventListener('change', onLayoutChange);
            } else if (typeof mobileQuery.addListener === 'function') {
                mobileQuery.addListener(onLayoutChange);
            }
        } else {
            window.addEventListener('resize', onLayoutChange, { passive: true });
        }

        setActive(firstValue);
    });
}

function initProductVideoPlayerUi() {
    document.querySelectorAll('[data-product-video-player]').forEach((player) => {
        if (!(player instanceof HTMLElement) || player.dataset.videoPlayerBound === '1') return;
        player.dataset.videoPlayerBound = '1';

        const playerContainer = player.parentElement;
        const frame = player.querySelector('[data-video-player-frame]');
        const video = player.querySelector('[data-video-player-video]');
        const source = player.querySelector('[data-video-player-source]');
        const poster = player.querySelector('[data-video-player-poster]');
        const overlay = player.querySelector('[data-video-player-overlay]');
        const message = player.querySelector('[data-video-player-message]');
        const startButton = player.querySelector('[data-video-player-start]');
        const choices = playerContainer
            ? Array.from(playerContainer.querySelectorAll('[data-video-choice]'))
            : [];
        let selectedKind = player.dataset.defaultKind === 'preview' ? 'preview' : 'full';

        const getMedia = (kind) => {
            const choice = choices.find((item) => item.dataset.kind === kind);
            const prefix = kind === 'preview' ? 'preview' : 'full';
            return {
                src: choice?.dataset.src || player.dataset[`${prefix}Src`] || '',
                embed: choice?.dataset.embed || player.dataset[`${prefix}Embed`] || '',
                allowed: (choice?.dataset.allowed ?? player.dataset[`${prefix}Allowed`]) === '1',
            };
        };

        const setSelectedChoice = () => {
            choices.forEach((choice) => {
                const active = choice.dataset.kind === selectedKind;
                choice.classList.toggle('is-active', active);
                choice.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        };

        const clearMedia = () => {
            if (video instanceof HTMLVideoElement) {
                video.pause();
                video.removeAttribute('src');
                if (source instanceof HTMLSourceElement) source.removeAttribute('src');
                video.load();
                video.hidden = true;
            }
            if (frame instanceof HTMLIFrameElement) {
                frame.src = 'about:blank';
                frame.hidden = true;
            }
        };

        const showPoster = (kind, guidance = '') => {
            clearMedia();
            if (poster instanceof HTMLImageElement) poster.hidden = false;
            if (overlay instanceof HTMLElement) overlay.hidden = false;

            const media = getMedia(kind);
            if (message instanceof HTMLElement) {
                const messageText = guidance || (media.allowed
                    ? (kind === 'preview' ? 'برای پخش پیش‌نمایش، دکمهٔ پخش را بزنید.' : '')
                    : 'برای تماشای ویدیوی کامل، ابتدا آن را از بخش اطلاعات و خرید تهیه کنید.');
                message.textContent = messageText;
                message.hidden = messageText.trim() === '';
            }
            if (startButton instanceof HTMLButtonElement) startButton.hidden = !media.allowed;
        };

        const withAutoplay = (url) => {
            try {
                const parsed = new URL(url, window.location.href);
                parsed.searchParams.set('autoplay', '1');
                return parsed.toString();
            } catch (e) {
                return url;
            }
        };

        const playSelected = (kind) => {
            const media = getMedia(kind);
            if (!media.allowed) {
                showPoster(kind);
                return;
            }

            if (poster instanceof HTMLImageElement) poster.hidden = true;
            if (overlay instanceof HTMLElement) overlay.hidden = true;

            if (media.embed && frame instanceof HTMLIFrameElement) {
                if (video instanceof HTMLVideoElement) video.hidden = true;
                frame.src = withAutoplay(media.embed);
                frame.hidden = false;
                return;
            }

            if (frame instanceof HTMLIFrameElement) {
                frame.src = 'about:blank';
                frame.hidden = true;
            }
            if (video instanceof HTMLVideoElement && source instanceof HTMLSourceElement) {
                source.src = media.src;
                video.hidden = false;
                video.load();
                video.play().catch(() => {});
            }
        };

        playerContainer?.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof Element)) return;

            const choice = target.closest('[data-video-choice]');
            if (choice instanceof HTMLButtonElement) {
                selectedKind = choice.dataset.kind === 'preview' ? 'preview' : 'full';
                setSelectedChoice();

                if (selectedKind === 'full') {
                    showPoster('full', getMedia('full').allowed
                        ? ''
                        : 'برای تماشای ویدیوی کامل، ابتدا آن را از بخش اطلاعات و خرید تهیه کنید.');
                } else {
                    playSelected('preview');
                }
                return;
            }

            if (target.closest('[data-video-player-start]')) playSelected(selectedKind);
        });

        setSelectedChoice();
        showPoster(selectedKind);
    });
}

function initCourseLessonPlayerUi() {
    document.querySelectorAll('[data-course-player]').forEach((player) => {
        if (!(player instanceof HTMLElement) || player.dataset.coursePlayerBound === '1') return;
        player.dataset.coursePlayerBound = '1';

        const video = player.querySelector('[data-course-player-video]');
        const source = player.querySelector('[data-course-player-source]');
        const frame = player.querySelector('[data-course-player-frame]');
        const title = player.querySelector('[data-course-player-title]');
        const placeholder = player.querySelector('[data-course-player-placeholder]');
        const poster = player.querySelector('[data-course-player-poster]');
        const options = Array.from(player.querySelectorAll('[data-course-player-option]'));

        const selectLesson = (option) => {
            if (!(option instanceof HTMLButtonElement) || option.disabled) return;

            const embedUrl = String(option.dataset.embed || '').trim();
            const videoUrl = String(option.dataset.src || '').trim();
            if (!embedUrl && !videoUrl) return;

            options.forEach((item) => {
                item.classList.toggle('is-active', item === option);
                item.setAttribute('aria-current', item === option ? 'true' : 'false');
            });

            if (title instanceof HTMLElement) title.textContent = option.dataset.title || '';
            if (placeholder instanceof HTMLElement) placeholder.hidden = true;
            if (poster instanceof HTMLImageElement) poster.hidden = true;

            if (embedUrl && frame instanceof HTMLIFrameElement) {
                if (video instanceof HTMLVideoElement) {
                    video.pause();
                    video.removeAttribute('src');
                    if (source instanceof HTMLSourceElement) source.removeAttribute('src');
                    video.load();
                    video.hidden = true;
                }
                try {
                    const autoplayUrl = new URL(embedUrl, window.location.href);
                    autoplayUrl.searchParams.set('autoplay', '1');
                    frame.src = autoplayUrl.toString();
                } catch (e) {
                    frame.src = embedUrl;
                }
                frame.hidden = false;
                return;
            }

            if (frame instanceof HTMLIFrameElement) {
                frame.src = 'about:blank';
                frame.hidden = true;
            }
            if (video instanceof HTMLVideoElement && source instanceof HTMLSourceElement) {
                source.src = videoUrl;
                video.hidden = false;
                video.load();
                video.play().catch(() => {});
            }
        };

        player.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof Element)) return;
            const option = target.closest('[data-course-player-option]');
            if (option) selectLesson(option);
        });

        const initialOption = options.find((option) => option.hasAttribute('data-course-player-initial'));
        if (initialOption) selectLesson(initialOption);
    });
}

function initProductsAllUi() {
    const shell = document.querySelector('[data-products-all]');
    if (!(shell instanceof HTMLElement)) {
        return;
    }

    if (shell.dataset.productsAllBound === '1') {
        return;
    }
    shell.dataset.productsAllBound = '1';

    const form = shell.querySelector('form[data-products-all-form]');
    const results = shell.querySelector('[data-products-all-results]');
    if (!(form instanceof HTMLFormElement) || !(results instanceof HTMLElement)) {
        return;
    }

    const typeInput = form.querySelector('input[name="type"]');
    const typeSelect = form.querySelector('[data-products-all-type-select]');
    const qInput = form.querySelector('input[name="q"]');
    let activeSwap = 0;

    const buildUrlFromForm = (pageUrl) => {
        if (typeof pageUrl === 'string' && pageUrl.trim() !== '') {
            return pageUrl;
        }

        const url = new URL(form.action, window.location.origin);
        const params = new URLSearchParams();
        const type = typeInput instanceof HTMLInputElement ? String(typeInput.value || '') : '';
        const q = qInput instanceof HTMLInputElement ? String(qInput.value || '') : '';

        if (type !== '') {
            params.set('type', type);
        }
        if (q.trim() !== '') {
            params.set('q', q.trim());
        }

        url.search = params.toString();
        return url.toString();
    };

    const setTypeUi = (type) => {
        if (typeSelect instanceof HTMLSelectElement) {
            typeSelect.value = String(type);
        }

        shell.querySelectorAll('[data-products-all-type]').forEach((btn) => {
            if (!(btn instanceof HTMLButtonElement)) {
                return;
            }
            const value = String(btn.dataset.productsAllType || '');
            const isActive = value === String(type);
            btn.classList.toggle('btn--primary', isActive);
            btn.classList.toggle('btn--ghost', !isActive);
        });
    };

    const swapResults = async (url, { pushState = true } = {}) => {
        const swapId = ++activeSwap;
        results.classList.add('is-fading');
        await new Promise((resolve) => setTimeout(resolve, 170));

        try {
            const response = await fetch(url, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-Products-All-Partial': '1',
                },
            });
            if (swapId !== activeSwap) {
                return;
            }
            if (!response.ok) {
                results.classList.remove('is-fading');
                window.location.href = url;
                return;
            }

            const html = await response.text();
            if (swapId !== activeSwap) {
                return;
            }
            results.innerHTML = html;
            results.classList.remove('is-fading');
            initProductCardMarquees();

            if (pushState) {
                history.pushState({}, '', url);
            } else {
                history.replaceState({}, '', url);
            }
        } catch (error) {
            if (swapId === activeSwap) {
                results.classList.remove('is-fading');
                window.location.href = url;
            }
        }
    };

    shell.addEventListener(
        'click',
        async (event) => {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }

            const typeBtn = target.closest('[data-products-all-type]');
            if (typeBtn instanceof HTMLButtonElement) {
                event.preventDefault();
                event.stopPropagation();
                const type = String(typeBtn.dataset.productsAllType || 'all');
                if (typeInput instanceof HTMLInputElement) {
                    typeInput.value = type;
                }
                setTypeUi(type);
                const url = buildUrlFromForm();
                await swapResults(url, { pushState: true });
                return;
            }

            const pageLink = target.closest('[data-products-all-page]');
            if (pageLink instanceof HTMLAnchorElement) {
                event.preventDefault();
                event.stopPropagation();
                const url = buildUrlFromForm(pageLink.href);
                await swapResults(url, { pushState: true });
            }
        },
        true
    );

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        event.stopPropagation();
        const url = buildUrlFromForm();
        await swapResults(url, { pushState: true });
    });

    if (typeSelect instanceof HTMLSelectElement) {
        typeSelect.addEventListener('change', async () => {
            if (typeInput instanceof HTMLInputElement) {
                typeInput.value = typeSelect.value;
            }
            setTypeUi(typeSelect.value);
            const url = buildUrlFromForm();
            await swapResults(url, { pushState: true });
        });
    }

    window.addEventListener('popstate', async () => {
        const url = new URL(window.location.href);
        const type = url.searchParams.get('type') || 'all';
        if (typeInput instanceof HTMLInputElement) {
            typeInput.value = type;
        }
        if (qInput instanceof HTMLInputElement) {
            qInput.value = url.searchParams.get('q') || '';
        }
        setTypeUi(type);
        await swapResults(url.toString(), { pushState: false });
    });

    const initialType = typeInput instanceof HTMLInputElement ? String(typeInput.value || 'all') : 'all';
    setTypeUi(initialType);
}

function initAdminProductInitialSelectsUi() {
    if (!isAdminTheme()) {
        return;
    }

    document.querySelectorAll('form[data-product-initial-selects]').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (form.dataset.productInitialSelectsBound === '1') {
            return;
        }
        form.dataset.productInitialSelectsBound = '1';

        form.setAttribute('autocomplete', 'off');

        const selects = Array.from(form.querySelectorAll('select[data-initial-value]')).filter((node) => node instanceof HTMLSelectElement);
        const sync = () => {
            selects.forEach((select) => {
                const initialValue = String(select.dataset.initialValue || '');
                if (String(select.value || '') !== initialValue) {
                    select.value = initialValue;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        };

        sync();
        setTimeout(sync, 0);
        setTimeout(sync, 180);
    });

    if (!window.__adminProductInitialSelectsPageshowBound) {
        window.__adminProductInitialSelectsPageshowBound = true;
        window.addEventListener('pageshow', () => {
            document.querySelectorAll('form[data-product-initial-selects]').forEach((form) => {
                if (!(form instanceof HTMLFormElement)) {
                    return;
                }

                const selects = Array.from(form.querySelectorAll('select[data-initial-value]')).filter((node) => node instanceof HTMLSelectElement);
                selects.forEach((select) => {
                    const initialValue = String(select.dataset.initialValue || '');
                    if (String(select.value || '') !== initialValue) {
                        select.value = initialValue;
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            });
        });
    }
}

function initAdminMediaPreviewUi() {
    if (!isAdminTheme()) {
        return;
    }

    const modal = document.querySelector('[data-media-preview-modal]');
    if (!(modal instanceof HTMLElement)) {
        return;
    }

    if (modal.dataset.bound === '1') {
        return;
    }
    modal.dataset.bound = '1';

    const titleNode = modal.querySelector('[data-media-preview-title]');
    const imageNode = modal.querySelector('[data-media-preview-image]');
    const videoNode = modal.querySelector('[data-media-preview-video]');
    const closeNodes = modal.querySelectorAll('[data-media-preview-close]');

    const hideAllMedia = () => {
        if (imageNode instanceof HTMLImageElement) {
            imageNode.style.display = 'none';
            imageNode.src = '';
        }
        if (videoNode instanceof HTMLVideoElement) {
            try {
                videoNode.pause();
            } catch (e) {}
            videoNode.removeAttribute('src');
            videoNode.load();
            videoNode.style.display = 'none';
        }
    };

    const close = () => {
        modal.hidden = true;
        document.body.classList.remove('has-modal');
        hideAllMedia();
    };

    closeNodes.forEach((node) => {
        node.addEventListener('click', close);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            close();
        }
    });

    const open = ({ src, type, title }) => {
        const safeSrc = String(src || '').trim();
        const kind = type === 'video' ? 'video' : 'image';
        if (!safeSrc) {
            return;
        }

        hideAllMedia();

        if (titleNode instanceof HTMLElement) {
            titleNode.textContent = String(title || (kind === 'video' ? 'پیش‌نمایش ویدیو' : 'پیش‌نمایش تصویر'));
        }

        if (kind === 'video' && videoNode instanceof HTMLVideoElement) {
            videoNode.src = safeSrc;
            videoNode.style.display = 'block';
            try {
                videoNode.play().catch(() => {});
            } catch (e) {}
        } else if (imageNode instanceof HTMLImageElement) {
            imageNode.src = safeSrc;
            imageNode.style.display = 'block';
        }

        modal.hidden = false;
        document.body.classList.add('has-modal');
    };

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const trigger = target.closest('[data-media-preview-src]');
        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        const src = trigger.getAttribute('data-media-preview-src') || '';
        const typeAttr = trigger.getAttribute('data-media-preview-type') || '';
        const label = trigger.getAttribute('data-media-preview-label') || '';

        event.preventDefault();
        open({
            src,
            type: typeAttr === 'video' ? 'video' : 'image',
            title: label,
        });
    });
}

function isAdminTheme() {
    return document.documentElement?.dataset?.theme === 'admin';
}

function formatBytes(bytes) {
    const value = Number(bytes || 0);
    if (!Number.isFinite(value) || value <= 0) {
        return '0 B';
    }

    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    const index = Math.min(units.length - 1, Math.floor(Math.log(value) / Math.log(1024)));
    const unit = units[index];
    const number = value / Math.pow(1024, index);
    const rounded = index === 0 ? Math.round(number) : Math.round(number * 10) / 10;
    return `${rounded} ${unit}`;
}

function showUploadUiMessage({ type = 'danger', title = '', message = '' } = {}) {
    if (window.showToast) {
        window.showToast({ type, title, message });
        return;
    }

    alert(message || title || 'خطا');
}

function enhanceFileInput(input) {
    if (!input || input.dataset.uploadEnhanced === '1') {
        return;
    }

    input.dataset.uploadEnhanced = '1';

    const wrapper = document.createElement('div');
    wrapper.className = 'upload-dropzone';

    const hint = document.createElement('div');
    hint.className = 'upload-dropzone__hint';
    hint.textContent = 'فایل را بکشید و رها کنید یا کلیک کنید';

    const fileInfo = document.createElement('div');
    fileInfo.className = 'upload-dropzone__file';

    const parent = input.parentNode;
    parent.insertBefore(wrapper, input);
    wrapper.appendChild(hint);
    wrapper.appendChild(fileInfo);
    wrapper.appendChild(input);

    const accept = (input.getAttribute('accept') || '').toLowerCase();
    const maxVideoBytes = 1024 * 1024 * 1024;

    const syncState = () => {
        const file = input.files && input.files[0] ? input.files[0] : null;
        if (!file) {
            fileInfo.textContent = '';
            return;
        }

        if (accept.includes('video') && file.size > maxVideoBytes) {
            input.value = '';
            fileInfo.textContent = '';
            showUploadUiMessage({
                type: 'danger',
                title: 'حجم فایل زیاد است',
                message: 'حداکثر حجم مجاز برای ویدیو ۱ گیگابایت است.',
            });
            return;
        }

        fileInfo.textContent = `${file.name} (${formatBytes(file.size)})`;
    };

    wrapper.addEventListener('dragover', (event) => {
        event.preventDefault();
        wrapper.classList.add('is-dragover');
    });

    wrapper.addEventListener('dragleave', () => {
        wrapper.classList.remove('is-dragover');
    });

    wrapper.addEventListener('drop', (event) => {
        event.preventDefault();
        wrapper.classList.remove('is-dragover');

        const dt = event.dataTransfer;
        const file = dt?.files && dt.files[0] ? dt.files[0] : null;
        if (!file) {
            return;
        }

        const transfer = new DataTransfer();
        transfer.items.add(file);
        input.files = transfer.files;
        syncState();
    });

    input.addEventListener('change', syncState);
    syncState();
}

function ensureFormProgressUi(form) {
    const existing = form.querySelector('[data-upload-progress]');
    if (existing) {
        return existing;
    }

    const host = document.createElement('div');
    host.className = 'upload-progress';
    host.hidden = true;
    host.dataset.uploadProgress = '1';

    const top = document.createElement('div');
    top.className = 'upload-progress__top';

    const label = document.createElement('div');
    label.className = 'upload-progress__label';
    label.textContent = 'در حال آپلود...';

    const percent = document.createElement('div');
    percent.className = 'upload-progress__percent';
    percent.textContent = '0%';

    const bar = document.createElement('div');
    bar.className = 'upload-progress__bar';

    const fill = document.createElement('div');
    bar.appendChild(fill);

    top.appendChild(label);
    top.appendChild(percent);
    host.appendChild(top);
    host.appendChild(bar);

    form.prepend(host);
    return host;
}

function bindAdminUploadForm(form) {
    if (!form || form.dataset.uploadBound === '1' || form.hasAttribute('data-picker-upload-form')) {
        return;
    }

    const hasFileInputs = form.querySelector('input[type="file"]') !== null;
    if (!hasFileInputs) {
        return;
    }

    form.dataset.uploadBound = '1';

    form.addEventListener('submit', (event) => {
        const fileInputs = Array.from(form.querySelectorAll('input[type="file"]'));
        const hasFiles = fileInputs.some((input) => (input.files || []).length > 0);
        if (!hasFiles) {
            return;
        }

        event.preventDefault();

        const progress = ensureFormProgressUi(form);
        const percentNode = progress.querySelector('.upload-progress__percent');
        const fill = progress.querySelector('.upload-progress__bar > div');

        const submitButtons = Array.from(form.querySelectorAll('button[type="submit"], input[type="submit"]'));
        submitButtons.forEach((btn) => {
            btn.disabled = true;
        });

        progress.hidden = false;
        if (percentNode) percentNode.textContent = '0%';
        if (fill) fill.style.width = '0%';

        const xhr = new XMLHttpRequest();
        xhr.open((form.getAttribute('method') || 'POST').toUpperCase(), form.getAttribute('action') || window.location.href);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.timeout = 0;

        xhr.upload.addEventListener('progress', (e) => {
            if (!e.lengthComputable) {
                return;
            }

            const pct = Math.min(100, Math.max(0, Math.round((e.loaded / e.total) * 100)));
            if (percentNode) percentNode.textContent = `${pct}%`;
            if (fill) fill.style.width = `${pct}%`;
        });

        xhr.addEventListener('load', () => {
            const url = xhr.responseURL || window.location.href;
            const contentType = (xhr.getResponseHeader('content-type') || '').toLowerCase();
            const html = xhr.responseText || '';

            if (contentType.includes('text/html') && html.trim() !== '') {
                history.replaceState(null, '', url);
                document.open();
                document.write(html);
                document.close();

                if (typeof window.initApp === 'function') {
                    window.initApp();
                }

                return;
            }

            window.location.href = url;
        });

        xhr.addEventListener('error', () => {
            submitButtons.forEach((btn) => {
                btn.disabled = false;
            });
            progress.hidden = true;

            showUploadUiMessage({
                type: 'danger',
                title: 'خطا',
                message: 'آپلود با خطا مواجه شد.',
            });
        });

        xhr.addEventListener('abort', () => {
            submitButtons.forEach((btn) => {
                btn.disabled = false;
            });
            progress.hidden = true;
        });

        xhr.send(new FormData(form));
    });
}

function initAdminUploadUi() {
    if (!isAdminTheme()) {
        return;
    }

    document.querySelectorAll('input[type="file"]').forEach((input) => {
        enhanceFileInput(input);
    });

    document.querySelectorAll('form[enctype="multipart/form-data"]').forEach((form) => {
        bindAdminUploadForm(form);
    });
}

function initAdminVideoSourceUi() {
    if (!isAdminTheme()) {
        return;
    }

    const form = document.querySelector('form[data-video-source-form="1"]');
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    if (form.dataset.videoSourceBound === '1') {
        return;
    }
    form.dataset.videoSourceBound = '1';

    const urlInput = form.querySelector('input[name="video_url"]');
    const fileInput = form.querySelector('input[name="video_file"]');
    const removeFileInput = form.querySelector('input[name="remove_video_file"][type="checkbox"]');
    if (!(urlInput instanceof HTMLInputElement) || !(fileInput instanceof HTMLInputElement)) {
        return;
    }

    const existingMedia = String(form.dataset.existingVideoMedia || '') === '1';
    const existingUrl = String(form.dataset.existingVideoUrl || '') === '1';

    const clearValidity = () => {
        urlInput.setCustomValidity('');
        fileInput.setCustomValidity('');
    };

    form.addEventListener('submit', (event) => {
        clearValidity();

        const hasUrlInput = String(urlInput.value || '').trim() !== '';
        const hasNewFile = !!(fileInput.files && fileInput.files.length > 0);
        const removeExistingFile = !!(removeFileInput instanceof HTMLInputElement && removeFileInput.checked);
        const hasUrlSource = hasUrlInput || (!hasNewFile && !hasUrlInput && existingUrl);

        const hasFileSource = hasNewFile || (existingMedia && !removeExistingFile && !hasUrlSource);
        const hasBoth = hasUrlSource && hasFileSource;
        const hasAny = hasUrlSource || hasFileSource;

        if (!hasBoth && hasAny) {
            return;
        }

        const message = hasBoth
            ? 'Only one source is allowed: either video URL or video file.'
            : 'Provide exactly one source: video URL or video file.';

        event.preventDefault();
        urlInput.setCustomValidity(message);
        fileInput.setCustomValidity(message);
        urlInput.reportValidity();
        showUploadUiMessage({
            type: 'danger',
            title: 'Validation',
            message,
        });
    });

    urlInput.addEventListener('input', clearValidity);
    fileInput.addEventListener('change', clearValidity);
    if (removeFileInput instanceof HTMLInputElement) {
        removeFileInput.addEventListener('change', clearValidity);
    }
}

function ensureTinyMceLoaded({ maxAttempts = 30, intervalMs = 250 } = {}) {
    return new Promise((resolve, reject) => {
        let attempts = 0;

        const tick = () => {
            attempts++;
            if (window.tinymce) {
                resolve(window.tinymce);
                return;
            }

            if (attempts >= maxAttempts) {
                reject(new Error('TinyMCE not available'));
                return;
            }

            window.setTimeout(tick, intervalMs);
        };

        tick();
    });
}

function initAdminWysiwygUi() {
    if (!isAdminTheme()) {
        return;
    }

    const targets = Array.from(document.querySelectorAll('textarea[data-wysiwyg="1"]'));
    if (targets.length === 0) {
        return;
    }

    ensureTinyMceLoaded().then((tinymce) => {
        targets.forEach((textarea) => {
            if (!(textarea instanceof HTMLTextAreaElement)) {
                return;
            }

            if (textarea.dataset.wysiwygBound === '1') {
                return;
            }

            const uploadUrlBase = textarea.dataset.wysiwygUploadUrl || '';
            const csrfToken = getCsrfToken();
            textarea.dataset.wysiwygBound = '1';

            try {
                tinymce.init({
                    target: textarea,
                    height: 420,
                    directionality: 'rtl',
                    language: 'fa',
                    language_url: 'https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/langs/fa.min.js',
                    menubar: false,
                    plugins: 'image link lists table code directionality',
                    toolbar: 'undo redo | formatselect | bold italic underline | alignleft aligncenter alignright alignjustify | rtl ltr | bullist numlist | link image | code',
                    images_upload_handler: (blobInfo, progress) => new Promise((resolve, reject) => {
                        const xhr = new XMLHttpRequest();
                        xhr.withCredentials = false;
                        xhr.open('POST', uploadUrlBase);
                        xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);

                        xhr.upload.onprogress = (e) => {
                            progress(e.loaded / e.total * 100);
                        };

                        xhr.onload = () => {
                            if (xhr.status === 403) {
                                reject({ message: 'HTTP Error: ' + xhr.status, remove: true });
                                return;
                            }

                            if (xhr.status < 200 || xhr.status >= 300) {
                                reject('HTTP Error: ' + xhr.status);
                                return;
                            }

                            const json = JSON.parse(xhr.responseText);

                            if (!json || typeof json.url !== 'string') {
                                reject('Invalid JSON: ' + xhr.responseText);
                                return;
                            }

                            resolve(json.url);
                        };

                        xhr.onerror = () => {
                            reject('Image upload failed due to a XHR Transport error. Code: ' + xhr.status);
                        };

                        const formData = new FormData();
                        formData.append('file', blobInfo.blob(), blobInfo.filename());

                        xhr.send(formData);
                    })
                });
            } catch {
                textarea.dataset.wysiwygBound = '0';
            }
        });
    }).catch(() => {});
}

function initAdminCourseLessonUi() {
    if (!isAdminTheme()) {
        return;
    }

    const addBtn = document.querySelector('[data-course-add-lesson]');
    const tbody = document.querySelector('tbody[data-course-lessons-list]');
    const template = document.querySelector('template[data-course-lesson-row-template]');
    const courseForm = document.querySelector('form#course-form');

    if (!addBtn || !tbody || !template || !(courseForm instanceof HTMLFormElement)) {
        return;
    }

    if (addBtn.dataset.bound === '1') {
        return;
    }

    addBtn.dataset.bound = '1';

    const lessonLists = Array.from(courseForm.querySelectorAll('tbody[data-course-lessons-list]'));

    const syncSortOrders = () => {
        lessonLists.forEach((list) => {
            const rows = Array.from(list.querySelectorAll('tr')).filter((row) => !row.hidden);
            rows.forEach((row, index) => {
                row.querySelectorAll('input[data-sort-order]').forEach((input) => {
                    input.value = String(index);
                });
            });
        });
    };

    const getDragAfterRow = (list, clientY) => {
        const rows = Array.from(list.querySelectorAll('tr')).filter((row) => !row.classList.contains('is-dragging'));

        let closestRow = null;
        let closestOffset = Number.NEGATIVE_INFINITY;

        rows.forEach((row) => {
            const box = row.getBoundingClientRect();
            const offset = clientY - box.top - box.height / 2;
            if (offset < 0 && offset > closestOffset) {
                closestOffset = offset;
                closestRow = row;
            }
        });

        return closestRow;
    };

    const bindDragAndDrop = (list) => {
        if (!(list instanceof HTMLElement) || list.dataset.dndBound === '1') {
            return;
        }

        list.dataset.dndBound = '1';

        let draggingRow = null;
        let armedRow = null;

        list.addEventListener('pointerdown', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            const handle = target.closest('[data-drag-handle]');
            if (!(handle instanceof HTMLElement)) {
                return;
            }

            const row = handle.closest('tr');
            if (!(row instanceof HTMLTableRowElement)) {
                return;
            }

            row.setAttribute('draggable', 'true');
            armedRow = row;
        });

        list.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            const handle = target.closest('[data-drag-handle]');
            if (!(handle instanceof HTMLElement)) {
                return;
            }

            const row = handle.closest('tr');
            if (!(row instanceof HTMLTableRowElement)) {
                return;
            }

            if (!draggingRow) {
                row.setAttribute('draggable', 'false');
            }
        });

        list.addEventListener('dragstart', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            const row = target.closest('tr');
            if (!(row instanceof HTMLTableRowElement)) {
                return;
            }

            if (row.getAttribute('draggable') !== 'true') {
                return;
            }

            draggingRow = row;
            armedRow = null;
            row.classList.add('is-dragging');

            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.dropEffect = 'move';
                event.dataTransfer.setData('text/plain', '1');
            }
        });

        list.addEventListener('dragend', () => {
            if (draggingRow) {
                draggingRow.classList.remove('is-dragging');
                draggingRow.setAttribute('draggable', 'false');
            }
            draggingRow = null;
            if (armedRow) {
                armedRow.setAttribute('draggable', 'false');
            }
            armedRow = null;
            syncSortOrders();
        });

        list.addEventListener('dragover', (event) => {
            if (!draggingRow) {
                return;
            }

            event.preventDefault();

            const afterRow = getDragAfterRow(list, event.clientY);
            if (!afterRow) {
                list.appendChild(draggingRow);
                return;
            }

            if (afterRow !== draggingRow) {
                list.insertBefore(draggingRow, afterRow);
            }
        });

        list.addEventListener('drop', (event) => {
            if (!draggingRow) {
                return;
            }

            event.preventDefault();
            syncSortOrders();
        });
    };

    lessonLists.forEach(bindDragAndDrop);
    syncSortOrders();

    tbody.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        const removeBtn = target.closest('[data-course-remove-lesson]');
        if (!(removeBtn instanceof HTMLElement)) {
            return;
        }

        const row = removeBtn.closest('tr');
        if (!(row instanceof HTMLElement)) {
            return;
        }

        const remove = () => {
            const idInput = row.querySelector('input[name$="[id]"]');
            const deleteInput = row.querySelector('input[name$="[delete]"]');

            if (idInput instanceof HTMLInputElement && deleteInput instanceof HTMLInputElement) {
                deleteInput.value = '1';
                row.hidden = true;
            } else {
                row.remove();
            }

            syncSortOrders();
        };

        if (window.adminConfirm) {
            window.adminConfirm({
                title: 'حذف ویدیو',
                message: 'آیا از حذف این ردیف مطمئن هستید؟',
                onConfirm: remove,
            });
            return;
        }

        if (confirm('آیا از حذف این ردیف مطمئن هستید؟')) {
            remove();
        }
    });

    addBtn.addEventListener('click', () => {
        let nextIndex = Math.max(0, parseInt(tbody.dataset.nextIndex || '0', 10) || 0);
        while (tbody.querySelector(`input[name="lessons[new_${nextIndex}][title]"]`)) {
            nextIndex += 1;
        }
        const key = `new_${nextIndex}`;
        const html = (template.innerHTML || '')
            .replaceAll('__KEY__', key)
            .replaceAll('__INDEX__', String(nextIndex));

        const host = document.createElement('tbody');
        host.innerHTML = html.trim();
        const row = host.firstElementChild;
        if (!row) {
            return;
        }

        tbody.appendChild(row);
        tbody.dataset.nextIndex = String(nextIndex + 1);

        const titleInput = row.querySelector('input[name*="[title]"]');
        if (titleInput) {
            titleInput.focus();
        }

        syncSortOrders();
    });

    courseForm.addEventListener('submit', (event) => {
        let errorMessage = '';
        let errorInput = null;

        const setError = (message, input) => {
            if (errorMessage !== '') {
                return;
            }
            errorMessage = message;
            if (input instanceof HTMLElement) {
                errorInput = input;
            }
        };

        const rows = Array.from(courseForm.querySelectorAll('tbody[data-course-lessons-list] tr'));
        rows.forEach((row) => {
            if (!(row instanceof HTMLTableRowElement)) {
                return;
            }

            const deleteInput = row.querySelector('input[name$="[delete]"]');
            if (deleteInput instanceof HTMLInputElement && deleteInput.value === '1') {
                return;
            }

            const titleInput = row.querySelector('input[name*="[title]"]');
            const urlInput = row.querySelector('input[data-lesson-video-url]');
            const fileInput = row.querySelector('input[data-lesson-video-file]');
            if (!(urlInput instanceof HTMLInputElement) || !(fileInput instanceof HTMLInputElement)) {
                return;
            }

            const removeMediaInput = row.querySelector('input[name*="[remove_media]"][type="checkbox"]');

            const title = titleInput instanceof HTMLInputElement ? String(titleInput.value || '').trim() : '';
            const hasUrl = String(urlInput.value || '').trim() !== '';
            const hasNewFile = !!(fileInput.files && fileInput.files.length > 0);
            const hasExistingMedia = row.dataset.existingMedia === '1' && !(removeMediaInput instanceof HTMLInputElement && removeMediaInput.checked);
            const isExistingRow = row.querySelector('input[name*="[id]"]') instanceof HTMLInputElement;

            const hasFileSource = hasNewFile || (isExistingRow && hasExistingMedia && !hasUrl);
            const hasAnySource = hasUrl || hasFileSource;
            const hasBothSources = hasUrl && hasFileSource;

            if (!isExistingRow && title === '' && !hasUrl && !hasNewFile) {
                return;
            }

            if (hasBothSources) {
                setError('Each lesson can have only one source: URL or file.', urlInput);
                return;
            }

            if (!hasAnySource) {
                setError('Each lesson must have exactly one source: URL or file.', urlInput);
                return;
            }

            if (title === '') {
                setError('Lesson title is required.', titleInput);
            }
        });

        if (errorMessage === '') {
            return;
        }

        event.preventDefault();
        if (errorInput instanceof HTMLElement && typeof errorInput.focus === 'function') {
            errorInput.focus();
        }
        showUploadUiMessage({
            type: 'danger',
            title: 'Validation',
            message: errorMessage,
        });
    });
}

function initAdminConfirmModalUi() {
    if (!isAdminTheme()) {
        return;
    }

    const modal = document.querySelector('[data-confirm-modal]');
    if (!(modal instanceof HTMLElement)) {
        return;
    }

    const titleNode = modal.querySelector('[data-confirm-title]');
    const messageNode = modal.querySelector('[data-confirm-message]');
    const confirmBtn = modal.querySelector('[data-confirm-confirm]');
    const cancelNodes = modal.querySelectorAll('[data-confirm-cancel]');

    let activeForm = null;
    let activeOnConfirm = null;

    const close = () => {
        modal.hidden = true;
        document.body.classList.remove('has-modal');
        activeForm = null;
        activeOnConfirm = null;
    };

    const open = ({ form = null, title = 'حذف', message = 'آیا مطمئن هستید؟', onConfirm = null } = {}) => {
        activeForm = form;
        activeOnConfirm = typeof onConfirm === 'function' ? onConfirm : null;

        if (form) {
            title = form.dataset.confirmTitle || title;
            message = form.dataset.confirmMessage || message;
        }

        if (titleNode) {
            titleNode.textContent = title;
        }
        if (messageNode) {
            messageNode.textContent = message;
        }

        modal.hidden = false;
        document.body.classList.add('has-modal');

        if (confirmBtn instanceof HTMLElement) {
            confirmBtn.focus();
        }
    };

    window.adminConfirm = ({ title = 'حذف', message = 'آیا مطمئن هستید؟', onConfirm } = {}) => {
        open({ title, message, onConfirm });
    };

    cancelNodes.forEach((node) => {
        node.addEventListener('click', close);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            close();
        }
    });

    modal.addEventListener('click', (event) => {
        const target = event.target;
        if (target === modal) {
            close();
        }
    });

    if (confirmBtn instanceof HTMLElement) {
        confirmBtn.addEventListener('click', () => {
            if (activeOnConfirm) {
                const callback = activeOnConfirm;
                close();
                callback();
                return;
            }

            if (!activeForm) {
                close();
                return;
            }

            activeForm.dataset.confirmBypass = '1';
            activeForm.submit();
        });
    }

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (form.dataset.confirm !== '1') {
            return;
        }

        if (form.dataset.confirmBypass === '1') {
            delete form.dataset.confirmBypass;
            return;
        }

        event.preventDefault();
        open({ form });
    });
}

function initAdminCategoryFormUi() {
    if (!isAdminTheme()) {
        return;
    }

    const typeSelects = Array.from(document.querySelectorAll('select[data-category-type]'));
    typeSelects.forEach((typeSelect) => {
        if (!(typeSelect instanceof HTMLSelectElement)) {
            return;
        }

        const host = typeSelect.closest('form') || document;
        const parentSelect = host.querySelector('select[data-category-parent]');
        if (!(parentSelect instanceof HTMLSelectElement)) {
            return;
        }

        if (typeSelect.dataset.bound === '1') {
            return;
        }
        typeSelect.dataset.bound = '1';

        const optionTemplates = Array.from(parentSelect.querySelectorAll('option')).map((option) => option.cloneNode(true));

        const sync = () => {
            const typeValue = String(typeSelect.value || '');
            const currentValue = String(parentSelect.value || '');

            parentSelect.innerHTML = '';

            optionTemplates.forEach((template) => {
                if (!(template instanceof HTMLOptionElement)) {
                    return;
                }

                const optionType = template.dataset.type;
                const isMatch = typeValue === '' || !optionType || optionType === typeValue;
                if (!isMatch) {
                    return;
                }

                parentSelect.appendChild(template.cloneNode(true));
            });

            const stillExists = Array.from(parentSelect.options).some((option) => option.value === currentValue);
            parentSelect.value = stillExists ? currentValue : '';
        };

        typeSelect.addEventListener('change', sync);
        sync();
    });
}

function initAdminSettingsTabsUi() {
    if (!isAdminTheme()) {
        return;
    }

    const tabsRoot = document.querySelector('[data-settings-tabs]');
    if (!(tabsRoot instanceof HTMLElement)) {
        return;
    }

    if (tabsRoot.dataset.bound === '1') {
        return;
    }
    tabsRoot.dataset.bound = '1';

    const tabs = Array.from(tabsRoot.querySelectorAll('[data-settings-tab]'));
    const panels = Array.from(document.querySelectorAll('[data-settings-panel]'));
    if (tabs.length === 0 || panels.length === 0) {
        return;
    }

    const activate = (key) => {
        tabs.forEach((tab) => {
            const tabKey = tab.getAttribute('data-settings-tab');
            const isActive = tabKey === key;
            tab.classList.toggle('is-active', isActive);
            tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        panels.forEach((panel) => {
            const panelKey = panel.getAttribute('data-settings-panel');
            panel.hidden = panelKey !== key;
        });
    };

    tabs.forEach((tab) => {
        if (tab instanceof HTMLButtonElement && tab.dataset.bound === '1') {
            return;
        }

        if (tab instanceof HTMLButtonElement) {
            tab.dataset.bound = '1';
        }

        tab.addEventListener('click', () => {
            const key = tab.getAttribute('data-settings-tab');
            if (!key) return;
            activate(key);
        });
    });

    const firstErrorPanel = panels.find((panel) => panel.querySelector('.field__error'));
    if (firstErrorPanel) {
        const key = firstErrorPanel.getAttribute('data-settings-panel');
        if (key) {
            activate(key);
            return;
        }
    }

    const firstKey = tabs[0]?.getAttribute('data-settings-tab');
    if (firstKey) {
        activate(firstKey);
    }
}

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta?.content) {
        return meta.content;
    }

    const tokenInput = document.querySelector('input[name="_token"]');
    if (tokenInput?.value) {
        return tokenInput.value;
    }

    return '';
}

function getOtpSendUrl() {
    const meta = document.querySelector('meta[name="otp-send-url"]');
    if (meta?.content) {
        return meta.content;
    }

    const config = parseAppConfig();
    if (config?.routes?.otp_send) {
        return config.routes.otp_send;
    }

    return '';
}

function setLoginMode(form, mode) {
    const actionInput = form.querySelector('[data-login-action]');
    const passwordSection = form.querySelector('[data-login-section="password"]');
    const otpSection = form.querySelector('[data-login-section="otp"]');
    const passwordBtn = form.querySelector('[data-login-mode="password"]');
    const otpBtn = form.querySelector('[data-login-mode="otp"]');
    const toggleBtn = form.querySelector('[data-login-mode-toggle]');

    if (mode === 'otp') {
        if (passwordSection) passwordSection.hidden = true;
        if (otpSection) otpSection.hidden = false;
        if (actionInput) actionInput.value = 'login_otp';

        if (passwordBtn) {
            passwordBtn.classList.remove('btn--primary');
            passwordBtn.classList.add('btn--ghost');
        }

        if (otpBtn) {
            otpBtn.classList.remove('btn--ghost');
            otpBtn.classList.add('btn--primary');
        }

        if (toggleBtn) {
            toggleBtn.textContent = 'ورود با رمز';
        }

        return;
    }

    if (passwordSection) passwordSection.hidden = false;
    if (otpSection) otpSection.hidden = true;
    if (actionInput) actionInput.value = 'login_password';

    if (passwordBtn) {
        passwordBtn.classList.remove('btn--ghost');
        passwordBtn.classList.add('btn--primary');
    }

    if (otpBtn) {
        otpBtn.classList.remove('btn--primary');
        otpBtn.classList.add('btn--ghost');
    }

    if (toggleBtn) {
        toggleBtn.textContent = 'ورود با کد';
    }
}

function initLoginUi() {
    const forms = document.querySelectorAll('form');
    forms.forEach((form) => {
        const actionInput = form.querySelector('[data-login-action]');
        if (!actionInput) {
            return;
        }

        const initialMode = (actionInput.value || '').includes('otp') ? 'otp' : 'password';
        setLoginMode(form, initialMode);

        form.querySelectorAll('[data-login-mode]').forEach((btn) => {
            if (btn.dataset.bound === '1') {
                return;
            }

            btn.dataset.bound = '1';
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-login-mode');
                setLoginMode(form, mode);
            });
        });

        form.querySelectorAll('[data-login-mode-toggle]').forEach((btn) => {
            if (btn.dataset.bound === '1') {
                return;
            }

            btn.dataset.bound = '1';
            btn.addEventListener('click', () => {
                const currentMode = (actionInput.value || '').includes('otp') ? 'otp' : 'password';
                const nextMode = currentMode === 'otp' ? 'password' : 'otp';
                setLoginMode(form, nextMode);
            });
        });
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        if (btn.dataset.bound === '1') {
            return;
        }

        btn.dataset.bound = '1';
        btn.addEventListener('click', () => {
            const group = btn.closest('.input-group') || btn.parentElement;
            const input = group?.querySelector('input');
            if (!input) {
                return;
            }

            const showIcon = btn.querySelector('[data-password-icon="show"]');
            const hideIcon = btn.querySelector('[data-password-icon="hide"]');
            const isPassword = input.type === 'password';

            input.type = isPassword ? 'text' : 'password';
            if (showIcon) showIcon.hidden = !isPassword;
            if (hideIcon) hideIcon.hidden = isPassword;
        });
    });
}

function initPasswordPolicyUi() {
    document.querySelectorAll('form').forEach((form) => {
        if (form.dataset.passwordPolicyBound === '1') {
            return;
        }

        const passwordInput = form.querySelector('input[name="password"]');
        if (!passwordInput) {
            return;
        }

        form.dataset.passwordPolicyBound = '1';

        const confirmationInput = form.querySelector('input[name="password_confirmation"]');
        const currentPasswordInput = form.querySelector('input[name="current_password"]');
        const loginActionInput = form.querySelector('[data-login-action]');

        const update = () => {
            const passwordVisible = isInputVisible(passwordInput);
            const confirmationVisible = confirmationInput ? isInputVisible(confirmationInput) : false;
            const currentPasswordVisible = currentPasswordInput ? isInputVisible(currentPasswordInput) : false;

            const loginRequiresPassword = loginActionInput && String(loginActionInput.value || '').includes('login_password');
            const policyRequired = passwordVisible && (passwordInput.required || loginRequiresPassword || (passwordInput.value || '').trim() !== '');
            const confirmationRequired = confirmationInput && confirmationVisible && (confirmationInput.required || (confirmationInput.value || '').trim() !== '');

            const passwordState = policyRequired
                ? (loginRequiresPassword
                    ? validateLoginPassword(passwordInput.value)
                    : validatePasswordPolicy(passwordInput.value))
                : { valid: true, message: '' };
            const confirmState = confirmationRequired
                ? validatePasswordConfirmation(passwordInput.value, confirmationInput.value)
                : { valid: true, message: '' };

            const passwordTouched = passwordInput.dataset.passwordTouched === '1';
            const confirmationTouched = confirmationInput ? confirmationInput.dataset.passwordTouched === '1' : false;

            const passwordShouldRender = passwordTouched && passwordVisible && (passwordInput.value || '').trim() !== '';
            const confirmationShouldRender = confirmationInput && confirmationTouched && confirmationVisible && (confirmationInput.value || '').trim() !== '';

            renderPasswordFeedback(passwordInput, passwordShouldRender ? passwordState : { valid: true, message: '' }, 'password');
            if (confirmationInput) {
                renderPasswordFeedback(
                    confirmationInput,
                    confirmationShouldRender ? confirmState : { valid: true, message: '' },
                    'password_confirmation'
                );
            }

            const currentPasswordOk =
                !currentPasswordInput ||
                !currentPasswordVisible ||
                !currentPasswordInput.required ||
                (currentPasswordInput.value || '').trim() !== '';

            const shouldDisable = passwordVisible && (!passwordState.valid || !confirmState.valid || !currentPasswordOk);
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
                if (btn instanceof HTMLButtonElement || btn instanceof HTMLInputElement) {
                    btn.disabled = shouldDisable;
                }
            });
        };

        passwordInput.addEventListener('input', update);
        passwordInput.addEventListener('blur', () => {
            if ((passwordInput.value || '').trim() !== '') {
                passwordInput.dataset.passwordTouched = '1';
            }
            update();
        });

        if (confirmationInput) {
            confirmationInput.addEventListener('input', update);
            confirmationInput.addEventListener('blur', () => {
                if ((confirmationInput.value || '').trim() !== '') {
                    confirmationInput.dataset.passwordTouched = '1';
                }
                update();
            });
        }

        if (currentPasswordInput) {
            currentPasswordInput.addEventListener('input', update);
        }

        form.querySelectorAll('[data-login-mode], [data-login-mode-toggle]').forEach((btn) => {
            if (btn.dataset.passwordPolicyBound === '1') {
                return;
            }
            btn.dataset.passwordPolicyBound = '1';
            btn.addEventListener('click', () => setTimeout(update, 0));
        });

        update();
    });
}

function isInputVisible(input) {
    if (!input) return false;
    if (input.closest('[hidden]')) return false;
    const style = window.getComputedStyle(input);
    if (style.display === 'none' || style.visibility === 'hidden') return false;
    return true;
}

function validateLoginPassword(rawValue) {
    const value = String(rawValue || '');
    if (value.length < 6) {
        return {
            valid: false,
            message: 'رمز عبور باید حداقل ۶ کاراکتر باشد.',
        };
    }

    if (!/^[A-Za-z0-9]+$/.test(value)) {
        return {
            valid: false,
            message: 'رمز عبور فقط باید شامل حروف انگلیسی و اعداد باشد.',
        };
    }

    return { valid: true, message: '' };
}

function validatePasswordPolicy(rawValue) {
    const value = String(rawValue || '');
    if (value.length < 6) {
        return {
            valid: false,
            message: 'رمز عبور باید حداقل ۶ کاراکتر باشد.',
        };
    }

    if (!/^[A-Za-z0-9]+$/.test(value)) {
        return {
            valid: false,
            message: 'رمز عبور فقط باید شامل حروف انگلیسی و اعداد باشد.',
        };
    }

    if (!/[A-Za-z]/.test(value) || !/\d/.test(value)) {
        return {
            valid: false,
            message: 'رمز عبور باید ترکیبی از حروف انگلیسی و اعداد باشد.',
        };
    }

    return { valid: true, message: '' };
}

function validatePasswordConfirmation(passwordRaw, confirmationRaw) {
    const password = String(passwordRaw || '');
    const confirmation = String(confirmationRaw || '');
    if (confirmation === '') {
        return { valid: false, message: 'تکرار رمز عبور را وارد کنید.' };
    }
    if (password !== confirmation) {
        return { valid: false, message: 'رمز عبور و تکرار آن یکسان نیست.' };
    }
    return { valid: true, message: '' };
}

function renderPasswordFeedback(input, state, key) {
    const field = input.closest('.field');
    if (!field) {
        return;
    }

    const nodeKey = `passwordPolicyNode_${key}`;
    let node = field.querySelector(`[data-${nodeKey}]`);
    if (!node) {
        node = document.createElement('div');
        node.setAttribute(`data-${nodeKey}`, '1');
        field.appendChild(node);
    }

    if (!state.message) {
        node.textContent = '';
        node.hidden = true;
        input.classList.remove('is-invalid');
        return;
    }

    node.hidden = false;
    node.textContent = state.message;
    node.className = 'field__error';
    input.classList.toggle('is-invalid', !state.valid);
}

function initOtpSenders() {
    document.querySelectorAll('[data-otp-send]').forEach((btn) => {
        if (btn.dataset.bound === '1') {
            return;
        }

        btn.dataset.bound = '1';
        btn.addEventListener('click', async () => {
            const form = btn.closest('form') || document;
            const phoneInput = form.querySelector('input[name="phone"]');
            const phone = (phoneInput?.value || '').trim();
            const purpose = btn.dataset.otpPurpose || '';

            const errorNode =
                btn.closest('[data-login-section="otp"]')?.querySelector('[data-otp-error]') ||
                btn.closest('.field')?.querySelector('[data-otp-error]') ||
                null;

            if (errorNode) {
                errorNode.hidden = true;
                errorNode.textContent = '';
            }

            if (!phone) {
                if (errorNode) {
                    errorNode.textContent = 'لطفا شماره موبایل را وارد کنید.';
                    errorNode.hidden = false;
                    return;
                }

                alert('لطفا شماره موبایل را وارد کنید.');
                return;
            }

            const url = getOtpSendUrl();
            if (!url) {
                alert('آدرس ارسال کد تنظیم نشده است.');
                return;
            }

            const token = getCsrfToken();
            const originalText = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'در حال ارسال...';

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ phone, purpose }),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok || !data.ok) {
                    const message = data.message || 'خطا در ارسال کد';
                    if (errorNode) {
                        errorNode.textContent = message;
                        errorNode.hidden = false;
                    } else if (window.showToast) {
                        window.showToast({ type: 'danger', title: 'خطا', message });
                    } else {
                        alert(message);
                    }

                    btn.disabled = false;
                    btn.textContent = originalText;
                    return;
                }

                if (data.toast && window.showToast) {
                    window.showToast(data.toast);
                }

                const cooldownSeconds = Math.max(1, Number(data.cooldown_seconds || 60));
                let remaining = cooldownSeconds;
                btn.textContent = `${remaining} ثانیه`;
                const timer = setInterval(() => {
                    remaining -= 1;
                    if (remaining <= 0) {
                        clearInterval(timer);
                        btn.disabled = false;
                        btn.textContent = originalText;
                        return;
                    }

                    btn.textContent = `${remaining} ثانیه`;
                }, 1000);
            } catch (error) {
                const message = error?.message || 'خطا در برقراری ارتباط';
                if (errorNode) {
                    errorNode.textContent = message;
                    errorNode.hidden = false;
                } else if (window.showToast) {
                    window.showToast({ type: 'danger', title: 'خطا', message });
                } else {
                    alert(message);
                }

                btn.disabled = false;
                btn.textContent = originalText;
            }
        });
    });
}

function clearAuthFormErrors(form) {
    form.querySelectorAll('[data-form-error], [data-field-error]').forEach((node) => {
        node.hidden = true;
        node.textContent = '';
    });
}

function showAuthFormError(form, message) {
    const node = form.querySelector('[data-form-error]');
    if (!node) {
        if (window.showToast) {
            window.showToast({ type: 'danger', title: 'خطا', message });
            return;
        }

        alert(message);
        return;
    }

    node.textContent = message;
    node.hidden = false;
}

function renderAuthValidationErrors(form, errors) {
    const entries = Object.entries(errors || {});
    if (entries.length === 0) {
        showAuthFormError(form, 'اطلاعات وارد شده صحیح نیست.');
        return;
    }

    entries.forEach(([field, messages]) => {
        const message = Array.isArray(messages) ? (messages[0] || '') : String(messages || '');
        const node = form.querySelector(`[data-field-error="${field}"]`);
        if (node) {
            node.textContent = message;
            node.hidden = false;
            return;
        }

        showAuthFormError(form, message);
    });
}

function initAjaxAuthForms() {
    document.querySelectorAll('form[data-auth-ajax="1"]').forEach((form) => {
        if (form.dataset.bound === '1') {
            return;
        }

        form.dataset.bound = '1';
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            clearAuthFormErrors(form);

            const submitBtn = form.querySelector('button[type="submit"]');
            const submitText = submitBtn ? submitBtn.textContent : '';
            const actionUrl = form.getAttribute('action') || '';

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'در حال ورود...';
            }

            try {
                const token = getCsrfToken();
                const response = await fetch(actionUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                    redirect: 'follow',
                });

                const data = await response.json().catch(() => ({}));

                if (response.ok && data?.ok) {
                    if (typeof window.closeModal === 'function') {
                        window.closeModal('auth-modal');
                    }

                    const redirectTo = data.redirect_to || window.location.href;
                    window.location.href = redirectTo;
                    return;
                }

                if (response.status === 422) {
                    renderAuthValidationErrors(form, data?.errors || {});
                    return;
                }

                const message = data?.message || 'خطا در ورود.';
                showAuthFormError(form, message);
            } catch (error) {
                showAuthFormError(form, error?.message || 'خطا در برقراری ارتباط.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitText;
                }
            }
        });
    });
}

const parseFlashes = () => {
    const node = document.querySelector('[data-flashes]');
    if (!node) {
        return { toast: null, otp_sent: null, errors: [] };
    }

    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return { toast: null, otp_sent: null, errors: [] };
    }
};

const parseAppConfig = () => {
    const node = document.querySelector('[data-app-config]');
    if (!node) {
        return { routes: {} };
    }

    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return { routes: {} };
    }
};

const showToast = ({ type = 'success', title = '', message = '', duration = null } = {}) => {
    const host = document.querySelector('[data-toast-host]');
    if (!host) {
        return;
    }

    const toast = document.createElement('div');
    toast.className = `toast toast--${type}`;

    if (title) {
        const titleNode = document.createElement('div');
        titleNode.className = 'toast__title';
        titleNode.textContent = title;
        toast.appendChild(titleNode);
    }

    if (message) {
        const messageNode = document.createElement('div');
        messageNode.className = 'toast__message';
        messageNode.textContent = message;
        toast.appendChild(messageNode);
    }

    host.appendChild(toast);

    const remove = () => {
        toast.remove();
    };

    const defaultDuration = ['danger', 'error', 'warning'].includes(type) ? 8000 : 7000;
    const requestedDuration = Number(duration);
    setTimeout(remove, Number.isFinite(requestedDuration) && requestedDuration > 0 ? requestedDuration : defaultDuration);
    toast.addEventListener('click', remove);
};

function initProductCardMarquees() {
    const cards = document.querySelectorAll('.card-product:not(.card-product--blog)');
    cards.forEach(card => {
        const title = card.querySelector('.card-product__title');
        if (!title) return;

        // Ensure title container styles
        title.style.overflow = 'hidden';
        title.style.whiteSpace = 'nowrap';
        title.style.display = 'block';
        title.style.height = '1.4em';
        title.style.lineHeight = '1.4';

        // Check if there is already a span inside. If not, wrap the content in a span.
        let inner = title.querySelector('.card-product__title-inner');
        if (!inner) {
            inner = document.createElement('span');
            inner.className = 'card-product__title-inner';
            inner.style.display = 'inline-block';
            inner.innerHTML = title.innerHTML;
            title.innerHTML = '';
            title.appendChild(inner);
        }

        // Measure widths
        const titleWidth = title.clientWidth;
        const innerWidth = inner.scrollWidth;

        if (innerWidth > titleWidth) {
            const overflowAmount = innerWidth - titleWidth;
            const isRtl = window.getComputedStyle(title).direction === 'rtl';
            if (isRtl) {
                inner.style.setProperty('--scroll-amount', `${overflowAmount + 8}px`);
            } else {
                inner.style.setProperty('--scroll-amount', `-${overflowAmount + 8}px`);
            }
            inner.classList.add('animate-marquee');
        } else {
            inner.classList.remove('animate-marquee');
            inner.style.removeProperty('--scroll-amount');
        }
    });
}

window.initProductCardMarquees = initProductCardMarquees;

let resizeTimeout;
window.addEventListener('resize', () => {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(initProductCardMarquees, 150);
});

// Handle flashes
document.addEventListener('DOMContentLoaded', () => {
    const flashes = parseFlashes();
    if (flashes.toast) {
        showToast(flashes.toast);
        return;
    }

    const errors = Array.isArray(flashes.errors) ? flashes.errors.filter((item) => String(item || '').trim() !== '') : [];
    if (errors.length > 0) {
        showToast({
            type: 'danger',
            title: 'خطا',
            message: errors[0],
        });
    }
});

// Expose toast to window so it can be used elsewhere
window.showToast = showToast;

if (!window.__adminRemoveMediaBound) {
    window.__adminRemoveMediaBound = true;

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        const removeBtn = target.closest('[data-remove-media-btn]');
        if (removeBtn) {
            const container = removeBtn.closest('[data-remove-media-field]');
            if (!container) return;
            const input = container.querySelector('[data-remove-media-input]');
            const preview = container.querySelector('[data-remove-media-preview]');
            const notice = container.querySelector('[data-remove-media-notice]');
            const fileInput = container.querySelector('[data-remove-media-file]');
            const localPreview = container.querySelector('[data-local-media-preview]');
            const localImage = container.querySelector('[data-local-media-preview-image]');
            if (input instanceof HTMLInputElement) input.value = '1';
            if (preview instanceof HTMLElement) preview.hidden = true;
            if (notice instanceof HTMLElement) notice.hidden = false;
            if (fileInput instanceof HTMLInputElement) fileInput.value = '';
            if (localPreview instanceof HTMLElement) localPreview.hidden = true;
            if (localImage instanceof HTMLImageElement) {
                if (localImage.dataset.objectUrl) URL.revokeObjectURL(localImage.dataset.objectUrl);
                localImage.removeAttribute('src');
                delete localImage.dataset.objectUrl;
            }
            return;
        }

        const undoBtn = target.closest('[data-remove-media-undo]');
        if (undoBtn) {
            const container = undoBtn.closest('[data-remove-media-field]');
            if (!container) return;
            const input = container.querySelector('[data-remove-media-input]');
            const preview = container.querySelector('[data-remove-media-preview]');
            const notice = container.querySelector('[data-remove-media-notice]');
            if (input instanceof HTMLInputElement) input.value = '0';
            if (preview instanceof HTMLElement) preview.hidden = false;
            if (notice instanceof HTMLElement) notice.hidden = true;
        }
    });

    document.addEventListener('change', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement) || !target.matches('[data-remove-media-file]')) return;
        if (!target.files || target.files.length === 0) return;
        const container = target.closest('[data-remove-media-field]');
        if (!container) return;
        const input = container.querySelector('[data-remove-media-input]');
        const notice = container.querySelector('[data-remove-media-notice]');
        if (input instanceof HTMLInputElement) input.value = '0';
        if (notice instanceof HTMLElement) notice.hidden = true;

        const file = target.files[0];
        const savedPreview = container.querySelector('[data-remove-media-preview]');
        const localPreview = container.querySelector('[data-local-media-preview]');
        const localImage = container.querySelector('[data-local-media-preview-image]');
        if (file && file.type.startsWith('image/') && localPreview instanceof HTMLElement && localImage instanceof HTMLImageElement) {
            if (savedPreview instanceof HTMLElement) savedPreview.hidden = true;
            if (localImage.dataset.objectUrl) URL.revokeObjectURL(localImage.dataset.objectUrl);
            const objectUrl = URL.createObjectURL(file);
            localImage.src = objectUrl;
            localImage.dataset.objectUrl = objectUrl;
            localPreview.hidden = false;
        }
    });
}
