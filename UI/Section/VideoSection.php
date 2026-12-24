<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class VideoSection extends SectionType
{
    public function code(): string
    {
        return 'video';
    }

    public function label(): string
    {
        return __('Video');
    }

    public function icon(): string
    {
        return '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="m10 9 5 3-5 3z"/>';
    }

    public function group(): string
    {
        return __('Media');
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/video';
    }

    /** @return array{kind: string, src: string}|null */
    public static function source(string $url): ?array
    {
        return match (true) {
            preg_match('~^https://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})~', $url, $m) === 1 => ['kind' => 'frame', 'src' => "https://www.youtube-nocookie.com/embed/{$m[1]}"],
            preg_match('~^https://(?:www\.)?vimeo\.com/(\d+)~', $url, $m) === 1 => ['kind' => 'frame', 'src' => "https://player.vimeo.com/video/{$m[1]}?dnt=1"],
            preg_match('~^https://\S+\.(mp4|webm)(\?\S*)?$~i', $url) === 1 => ['kind' => 'file', 'src' => $url],
            default => null,
        };
    }

    public function fields(): array
    {
        return [
            FormField::make('url', __('Address'))->rules(['required', 'url:https', 'max:500'])->comment(__('YouTube, Vimeo or an .mp4 file.')),
            FormField::make('title', __('Title'))->rules(['nullable', 'string', 'max:191'])->comment(__('Read by screen readers.')),
        ];
    }
}
