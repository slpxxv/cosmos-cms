<section id="{{ $section->anchor() }}" class="cms-section">
@if ($section->text('heading') !== '')
    <h2>{{ $section->text('heading') }}</h2>
@endif
    {!! $block->content($section->text('content')) !!}
</section>
