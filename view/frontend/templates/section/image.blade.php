@php($image = $block->image((int) $section->text('media_id')))
@if ($image !== '' || $block->isPreview())
<figure class="cms-image cms-width-{{ (int) $section->text('width') ?: 100 }} cms-align-{{ $section->text('align') ?: 'left' }}">
@if ($image === '')
    <div class="cms-image__empty">{{ __('Choose an image') }}</div>
@elseif ($section->text('link') !== '')
    <a href="{{ $section->text('link') }}">{!! $image !!}</a>
@else
    {!! $image !!}
@endif
@if ($section->text('caption') !== '')
    <figcaption>{{ $section->text('caption') }}</figcaption>
@endif
</figure>
@endif
