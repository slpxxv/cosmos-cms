@php($video = \Cosmos\Cms\UI\Section\VideoSection::source($section->text('url')))
@if ($video !== null)
<div class="cms-video">
@if ($video['kind'] === 'frame')
    <iframe src="{{ $video['src'] }}" title="{{ $section->text('title') ?: __('Video') }}" loading="lazy" allow="fullscreen; picture-in-picture" allowfullscreen></iframe>
@else
    <video src="{{ $video['src'] }}" controls preload="metadata" aria-label="{{ $section->text('title') ?: __('Video') }}"></video>
@endif
</div>
@endif
