<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class BannerSection extends SectionType
{
    public function code(): string
    {
        return 'banner';
    }

    public function label(): string
    {
        return __('Banner');
    }

    public function group(): string
    {
        return __('Media');
    }

    public function icon(): string
    {
        return '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="M6 9h9M6 12h5"/>';
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/banner';
    }

    public function defaults(): array
    {
        return ['heading' => __('Banner'), 'align' => 'left', 'height' => 'medium', 'overlay' => '1'];
    }

    public function fields(): array
    {
        return [
            FormField::make('media_id', __('Background image'))->type('image'),
            FormField::make('heading', __('Heading'))->rules(['nullable', 'string', 'max:255']),
            FormField::make('content', __('Content'))->type('richtext')->rules(['nullable', 'string']),
            FormField::make('label', __('Button label'))->rules(['nullable', 'string', 'max:191']),
            FormField::make('link', __('Button link'))->rules(['nullable', 'string', 'max:500', self::LINK]),
            FormField::make('height', __('Height'))->type('select', ['small' => __('Small'), 'medium' => __('Medium'), 'large' => __('Large')])->rules(['required']),
            FormField::make('align', __('Alignment'))->type('select', ['left' => __('Left'), 'center' => __('Centre'), 'right' => __('Right')])->rules(['required']),
            FormField::make('overlay', __('Darken the image'))->type('toggle')->comment(__('Keeps the text readable.')),
            FormField::make('background', __('Background'))->type('color'),
            FormField::make('color', __('Text colour'))->type('color'),
        ];
    }
}
