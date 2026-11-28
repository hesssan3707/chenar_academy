<div class="admin-modal" data-admin-media-picker data-media-index-url="{{ route('admin.media.index') }}" hidden>
    <div class="admin-modal__backdrop" data-admin-media-picker-close></div>
    <div class="admin-modal__panel">
        <div class="admin-modal__header">
            <div class="admin-modal__title">انتخاب از رسانه‌ها</div>
            <button class="btn btn--ghost btn--sm" type="button" data-admin-media-picker-close>بستن</button>
        </div>
        <iframe class="admin-modal__frame" data-admin-media-picker-frame title="انتخاب رسانه"></iframe>
    </div>
</div>
<script>
(() => {
    const modal = document.querySelector('[data-admin-media-picker]');
    const frame = modal?.querySelector('[data-admin-media-picker-frame]');
    let activeField = null;
    const close = () => {
        if (!modal || !frame) return;
        modal.hidden = true;
        frame.src = 'about:blank';
        document.body.classList.remove('has-modal');
        activeField = null;
    };
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-open-media-picker]');
        if (!button) return;
        const fieldName = button.dataset.openMediaPicker;
        const type = button.dataset.mediaType || (fieldName === 'cover_media_id' || fieldName.includes('preview_image') ? 'image' : (fieldName.includes('pdf') || fieldName.includes('booklet_file') ? 'pdf' : 'video'));
        if (!modal || !frame) return;
        activeField = fieldName;
        frame.src = modal.dataset.mediaIndexUrl + '?picker=1&field=' + encodeURIComponent(fieldName) + '&type=' + encodeURIComponent(type);
        modal.hidden = false;
        document.body.classList.add('has-modal');
    });
    modal?.querySelectorAll('[data-admin-media-picker-close]').forEach((button) => button.addEventListener('click', close));
    document.querySelectorAll('[data-clear-media-picker]').forEach((button) => button.addEventListener('click', () => {
        const name = button.dataset.clearMediaPicker;
        const input = document.querySelector(`[name="${CSS.escape(name)}"]`);
        if (input) input.value = '';
        const remove = button.closest('.field')?.querySelector('[data-remove-media-input]');
        if (remove) remove.value = '1';
        const hint = document.querySelector(`[data-media-picker-selection="${CSS.escape(name)}"]`);
        if (hint) { hint.textContent = ''; hint.hidden = true; }
        const field = button.closest('.field');
        const image = field?.querySelector('[data-cover-media-image]');
        const preview = field?.querySelector('[data-cover-media-preview]');
        if (image) image.removeAttribute('src');
        if (preview) preview.hidden = true;
    }));
    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin || event.data?.type !== 'admin-media-picked' || event.data?.field !== activeField) return;
        const name = activeField;
        if (name.endsWith('[]')) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = String(event.data.mediaId || '');
            const button = document.querySelector(`[data-open-media-picker="${CSS.escape(name)}"]`);
            button?.before(input);
        } else {
            const input = document.querySelector(`[name="${CSS.escape(name)}"]`);
            if (input) input.value = String(event.data.mediaId || '');
        }
        const hint = document.querySelector(`[data-media-picker-selection="${CSS.escape(name)}"]`);
        if (hint) { hint.textContent = event.data.isVideo ? 'ویدیوی انتخاب شده است.' : (event.data.isPdf ? 'فایل PDF انتخاب شده است.' : 'رسانه انتخاب شده است.'); hint.hidden = false; }
        const button = document.querySelector(`[data-open-media-picker="${CSS.escape(name)}"]`);
        const field = button?.closest('.field');
        const image = field?.querySelector('[data-cover-media-image]');
        const preview = field?.querySelector('[data-cover-media-preview]');
        if (image && event.data.streamUrl) { image.src = event.data.streamUrl; if (preview) preview.hidden = false; }
        const remove = field?.querySelector('[data-remove-media-input]');
        if (remove) remove.value = '0';
        close();
    });
})();
</script>
