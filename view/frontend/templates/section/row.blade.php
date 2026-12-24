@php($image = $block->image((int) $section->text('media_id')))
<div class="cms-row cms-pad-{{ $section->text('padding') ?: 'none' }} cms-height-{{ $section->text('height') ?: 'auto' }} cms-vertical-{{ $section->text('vertical') ?: 'top' }}"{!! $block->colours($section) !!}>
@if ($image !== '')
    <div class="cms-backdrop" aria-hidden="true">{!! $image !!}</div>
@endif
    <div class="cms-column"{!! $block->slot() !!}>{!! $block->column($section) !!}</div>
</div>
