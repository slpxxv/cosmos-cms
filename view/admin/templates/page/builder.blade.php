<div class="cms-open"><button type="button" class="btn btn--primary" id="pb-open">{{ __('Edit with Page Builder') }}</button></div>
<div class="pb" id="pb">
    <aside class="pb__left" aria-label="{{ __('Elements') }}">
        <label class="pb__find"><svg data-icon="find"></svg><input type="search" id="pb-find" placeholder="{{ __('Find items') }}" aria-label="{{ __('Find items') }}"></label>
        <div id="pb-types"></div>
        <p class="pb__none" id="pb-none" hidden>{{ __('Nothing found.') }}</p>
        <details class="pb__group" id="pb-structure">
            <summary>{{ __('Structure') }}</summary>
            <ol class="pb__tree" id="pb-tree"></ol>
        </details>
    </aside>
    <div class="pb__main">
        <div class="pb__bar">
            <div class="pb__devices" role="group" aria-label="{{ __('Screen size') }}">
                <button type="button" data-device="desktop" aria-pressed="true" aria-label="{{ __('Desktop') }}" title="{{ __('Desktop') }}"><svg data-icon="desktop"></svg></button>
                <button type="button" data-device="phone" aria-pressed="false" aria-label="{{ __('Phone') }}" title="{{ __('Phone') }}"><svg data-icon="phone"></svg></button>
            </div>
            <button type="button" class="pb__icon" id="pb-undo" aria-label="{{ __('Undo') }}" title="{{ __('Undo') }} (Ctrl/⌘ Z)" disabled><svg data-icon="undo"></svg></button>
            <button type="button" class="pb__icon" id="pb-redo" aria-label="{{ __('Redo') }}" title="{{ __('Redo') }} (Ctrl/⌘ Shift Z)" disabled><svg data-icon="redo"></svg></button>
            <span class="pb__status" id="pb-status" role="status"></span>
            <button type="button" class="pb__text" id="pb-apply">{{ __('Apply Template') }}</button>
            <button type="button" class="pb__text" id="pb-keep">{{ __('Save as Template') }}</button>
            <button type="button" class="pb__close" id="pb-close" aria-label="{{ __('Close Page Builder') }}" title="{{ __('Close Page Builder') }}"><svg data-icon="shrink"></svg></button>
        </div>
        <div class="pb__stage" id="pb-stage"></div>
    </div>
    <aside class="pb__right" id="pb-settings" aria-label="{{ __('Settings') }}" hidden></aside>
    <dialog class="pb__dialog" id="pb-dialog"></dialog>
    <p class="visually-hidden" id="pb-live" aria-live="polite"></p>
    <script type="application/json" id="pb-data">{!! $block->getBuilderConfig() !!}</script>
</div>
