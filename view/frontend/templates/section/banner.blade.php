@php($image = $block->image((int) $section->text('media_id')))
<div class="cms-banner cms-banner--{{ $section->text('height') ?: 'medium' }} cms-align-{{ $section->text('align') ?: 'left' }}"{!! $block->colours($section) !!}>
@if ($image !== '')
    <div class="cms-backdrop @if ($section->text('overlay') === '1') cms-backdrop--dark @endif" aria-hidden="true">{!! $image !!}</div>
@endif
    <div class="cms-banner__body">
@if ($section->text('heading') !== '')
        <h2 class="cms-heading"{!! $block->editable($section, 'heading') !!}>{{ $section->text('heading') }}</h2>
@endif
@if ($section->text('content') !== '')
        <div class="cms-text"{!! $block->editable($section, 'content') !!}>{!! $block->content($section->text('content')) !!}</div>
@endif
@if ($section->text('label') !== '' && $section->text('link') !== '')
        <a class="cms-button cms-button--primary" href="{{ $section->text('link') }}"{!! $block->editable($section, 'label') !!}>{{ $section->text('label') }}</a>
@endif
    </div>
</div>
