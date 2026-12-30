@php($values = $block->getValues())
<form id="{{ $block->getForm()->id() }}" class="cms-form" method="post" action="{{ $block->getData('action') }}" novalidate data-unsaved-guard>
    @csrf
    @if ($block->getData('method', 'POST') !== 'POST') @method($block->getData('method')) @endif
    <input type="hidden" name="sections" id="cms-sections" value="{{ old('sections') }}">

@foreach ($block->getGroups() as $code => $group)
@if ($group['label'] === '')
    <div class="form-panel cms-group">
@foreach ($group['fields'] as $field)
        {!! $block->renderField($field, $values[$field->name] ?? null) !!}
@endforeach
    </div>
@else
    <details class="form-panel cms-group" id="group-{{ $code }}" @if ($group['open'] || $errors->hasAny(array_map(fn ($field) => $field->name, $group['fields']))) open @endif>
        <summary class="form-panel__head"><span>{{ $group['label'] }}</span><svg class="cms-group__changed" viewBox="0 0 24 24" role="img" aria-label="{{ __('Changed') }}" hidden><path d="m4 20 1-4L16 5l3 3L8 19z"/></svg></summary>
        <div class="cms-group__body">
@foreach ($group['fields'] as $field)
            {!! $block->renderField($field, $values[$field->name] ?? null) !!}
@endforeach
@if ($code === 'content')
            {!! $block->renderBuilder() !!}
@elseif ($code === 'seo')
            <div class="form-row">
                <span class="form-row__label">{{ __('Search result') }}</span>
                <div class="form-row__control">
                <div class="cms-result" data-search-result data-site="{{ $block->siteUrl() }}" data-texts="{{ json_encode(\Cosmos\Cms\UI\Block\ScriptTexts::page()) }}">
                    <span class="cms-result__url"></span><span class="cms-result__title"></span><span class="cms-result__text"></span>
                </div>
                </div>
            </div>
@endif
        </div>
    </details>
@endif
@endforeach
</form>
