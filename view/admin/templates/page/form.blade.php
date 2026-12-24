@php($values = $block->getValues())
@php($page = $block->getPage())
<form id="{{ $block->getForm()->id() }}" class="cms-form" method="post" action="{{ $block->getData('action') }}" novalidate data-unsaved-guard>
    @csrf
    @if ($block->getData('method', 'POST') !== 'POST') @method($block->getData('method')) @endif

@foreach ($block->getGroups() as $code => $group)
    <details class="cms-group" id="group-{{ $code }}" @if ($group['open'] || $errors->hasAny(array_map(fn ($field) => $field->name, $group['fields']))) open @endif>
        <summary>{{ $group['label'] }}</summary>
        <div class="cms-group__body">
        @if ($code === 'content')
            @if ($page === null)
                <p class="muted">{{ __('Save the page first. Page Builder opens from here afterwards.') }}</p>
            @else
                @php($sections = $block->getSections())
                <div class="cms-content">
                    @if ($page->isActive())
                        <a class="cms-content__preview" href="{{ route('admin.cms-builder.edit', $page->id()) }}" aria-label="{{ __('Edit with Page Builder') }}">
                            <iframe src="{{ $page->isHome() ? '/' : '/'.$page->identifier() }}" title="{{ __('Published page') }}" loading="lazy" tabindex="-1" inert></iframe>
                        </a>
                    @endif
                    <div class="cms-content__about">
                        <a class="btn btn--primary" href="{{ route('admin.cms-builder.edit', $page->id()) }}">{{ __('Edit with Page Builder') }}</a>
                        @if ($sections === [])
                            <p class="muted">{{ __('This page has no elements yet.') }}</p>
                        @else
                            <p class="muted">{{ trans_choice('{1} 1 element|[2,*] :count elements', count($sections), ['count' => count($sections)]) }}</p>
                            <ul class="cms-content__list">
                            @foreach ($sections as $section)
                                <li @class(['is-hidden' => ! $section->isActive()])>{{ $section->name() }}</li>
                            @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @endif
            <details class="cms-html" @if (trim((string) ($values['content'] ?? '')) !== '' || $page === null || $errors->has('content')) open @endif>
                <summary>{{ __('HTML above the elements') }}</summary>
                @foreach ($group['fields'] as $field){!! $block->renderField($field, $values[$field->name] ?? null) !!}@endforeach
            </details>
        @else
            @foreach ($group['fields'] as $field)
                {!! $block->renderField($field, $values[$field->name] ?? null) !!}
            @endforeach
            @if ($code === 'seo')
                <div class="cms-field">
                    <span class="cms-field__label">{{ __('Search result') }}</span>
                    <div class="cms-result" data-search-result data-site="{{ $block->siteUrl() }}">
                        <span class="cms-result__url"></span><span class="cms-result__title"></span><span class="cms-result__text"></span>
                    </div>
                </div>
            @endif
        @endif
        </div>
    </details>
@endforeach
</form>
