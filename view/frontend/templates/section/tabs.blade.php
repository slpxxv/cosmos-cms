@php($titles = $block->slots($section))
<div class="cms-tabs">
    <div class="cms-tabs__list cms-align-{{ $section->text('align') ?: 'left' }}" role="tablist" aria-label="{{ $section->name() }}">
@foreach ($titles as $i => $title)
        <button type="button" role="tab" id="{{ $section->anchor() }}-tab-{{ $i + 1 }}" aria-controls="{{ $section->anchor() }}-panel-{{ $i + 1 }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" @if ($i > 0) tabindex="-1" @endif>{{ $title }}</button>
@endforeach
    </div>
@foreach ($titles as $i => $title)
    <div class="cms-column cms-tabs__panel" role="tabpanel" id="{{ $section->anchor() }}-panel-{{ $i + 1 }}" aria-labelledby="{{ $section->anchor() }}-tab-{{ $i + 1 }}" @if ($i > 0) hidden @endif{!! $block->slot($i) !!}>{!! $block->column($section, $i, count($titles)) !!}</div>
@endforeach
</div>
