<div class="pb" id="pb">
    <header class="pb__bar">
        <a class="btn btn--ghost" href="{{ route('admin.cms-pages.edit', $block->getPage()->id()) }}">← {{ __('Back') }}</a>
        <h1 class="pb__title">{{ $block->getPage()->title() }}</h1>
        <span class="pb__status" id="pb-status" role="status"></span>
        <div class="pb__group" role="group" aria-label="{{ __('Screen size') }}">
            <button type="button" class="btn btn--small" data-device="desktop" aria-pressed="true">{{ __('Desktop') }}</button>
            <button type="button" class="btn btn--small" data-device="tablet" aria-pressed="false">{{ __('Tablet') }}</button>
            <button type="button" class="btn btn--small" data-device="phone" aria-pressed="false">{{ __('Phone') }}</button>
        </div>
        <div class="pb__group">
            <button type="button" class="btn btn--small" id="pb-undo" title="Ctrl/⌘ Z" disabled>{{ __('Undo') }}</button>
            <button type="button" class="btn btn--small" id="pb-redo" title="Ctrl/⌘ Shift Z" disabled>{{ __('Redo') }}</button>
        </div>
        <button type="button" class="btn" id="pb-panels" aria-pressed="false">{{ __('Hide panels') }}</button>
        <button type="button" class="btn btn--primary" id="pb-save" title="Ctrl/⌘ S" disabled>{{ __('Save and publish') }}</button>
    </header>
    <aside class="pb__side pb__left" aria-label="{{ __('Elements and structure') }}">
        <div id="pb-types"></div>
        <h2 class="pb__heading">{{ __('Structure') }}</h2>
        <ol class="pb__tree" id="pb-tree"></ol>
    </aside>
    <main class="pb__stage" id="pb-stage" aria-label="{{ __('Preview') }}"></main>
    <aside class="pb__side pb__right" id="pb-settings" aria-label="{{ __('Settings') }}"></aside>
    <p class="visually-hidden" id="pb-live" aria-live="polite"></p>
    <script type="application/json" id="pb-data">{!! $block->getConfig() !!}</script>
</div>
