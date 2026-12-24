<div class="cms-slider" role="group" aria-label="{{ $section->text('label') ?: $section->name() }}">
    <div class="cms-slides" tabindex="0"{!! $block->slot(0, 'x') !!}>{!! $block->column($section) !!}</div>
    <div class="cms-slider__nav">
        <button type="button" data-cms-slide="-1" aria-label="{{ __('Previous slide') }}">←</button>
        <button type="button" data-cms-slide="1" aria-label="{{ __('Next slide') }}">→</button>
    </div>
</div>
