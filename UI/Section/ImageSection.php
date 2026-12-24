<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class ImageSection extends SectionType
{
    public function code(): string
    {
        return 'image';
    }

    public function label(): string
    {
        return __('Image');
    }

    public function icon(): string
    {
        return '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="m6 16 4-5 3 3 2-2 3 4z"/>';
    }

    public function group(): string
    {
        return __('Media');
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/image';
    }

    public function defaults(): array
    {
        return ['width' => '100', 'align' => 'left'];
    }

    public function fields(): array
    {
        return [
            FormField::make('media_id', __('Image'))->type('image')->comment(__('The description for screen readers is set in the media library.')),
            FormField::make('caption', __('Caption'))->rules(['nullable', 'string', 'max:255']),
            FormField::make('link', __('Link'))->rules(['nullable', 'string', 'max:500', self::LINK]),
            FormField::make('width', __('Width'))->type('select', ['100' => '100%', '75' => '75%', '50' => '50%', '25' => '25%']),
            FormField::make('align', __('Alignment'))->type('select', ['left' => __('Left'), 'center' => __('Centre'), 'right' => __('Right')]),
        ];
    }
}
