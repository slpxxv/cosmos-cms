@php($widths = $block->slots($section))
<div class="cms-columns cms-columns--{{ $section->text('layout') ?: '1' }} cms-gap-{{ $section->text('gap') ?: 'medium' }}">
@foreach ($widths as $column => $width)
    <div class="cms-column"{!! $block->slot($column) !!}>{!! $block->column($section, $column, count($widths)) !!}</div>
@endforeach
</div>
