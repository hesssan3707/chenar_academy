@if ($errors->any())
    <div class="validation-errors" style="margin-bottom: 20px; padding: 16px; background-color: var(--ds-color-danger-soft); border: 1px solid var(--ds-color-danger-border); border-radius: 8px;">
        <div style="margin-bottom: 12px; font-weight: 600; color: var(--ds-color-danger);">خطاهای اعتبارسنجی</div>
        <ul style="margin: 0; padding-left: 20px; color: var(--ds-color-danger);">
            @foreach ($errors->all() as $error)
                <li style="margin-bottom: 8px;">{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
