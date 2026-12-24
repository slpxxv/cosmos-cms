@php($widths = explode('-', $section->text('layout') ?: '1'))
<div class="cms-row cms-row--{{ $section->text('layout') ?: '1' }} cms-gap-{{ $section->text('gap') ?: 'medium' }} cms-pad-{{ $section->text('padding') ?: 'none' }}" style="{{ collect(['background' => $section->text('background'), 'color' => $section->text('color')])->filter(fn ($value) => preg_match('/^#[0-9a-f]{6}$/i', $value))->map(fn ($value, $key) => "{$key}:{$value}")->implode(';') }}">
@foreach ($widths as $column => $width)
    <div class="cms-column" @if ($block->isPreview()) data-cms-column="{{ $column }}" @endif>{!! $block->column($section, $column, count($widths)) !!}</div>
@endforeach
</div>
