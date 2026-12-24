<div class="cms-save">
    <button type="submit" form="page-form" class="btn btn--primary" id="cms-save">{{ __('Save') }}</button>
    <details>
        <summary class="btn btn--primary" aria-label="{{ __('More ways to save') }}"><svg viewBox="0 0 12 12" aria-hidden="true"><path d="M1.5 3h9L6 9.5z"/></svg></summary>
        <div>
            <button type="submit" form="page-form" name="after" value="duplicate">{{ __('Save & Duplicate') }}</button>
            <button type="submit" form="page-form" name="after" value="close">{{ __('Save & Close') }}</button>
        </div>
    </details>
</div>
