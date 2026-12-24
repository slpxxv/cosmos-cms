<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class ButtonSection extends SectionType
{
    public function code(): string
    {
        return 'button';
    }

    public function label(): string
    {
        return __('Button');
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/button';
    }

    public function defaults(): array
    {
        return ['label' => __('Button'), 'link' => '#', 'style' => 'primary', 'align' => 'left'];
    }

    public function fields(): array
    {
        return [
            FormField::make('label', __('Label'))->rules(['required', 'string', 'max:191']),
            FormField::make('link', __('Link'))->rules(['required', 'string', 'max:500', self::LINK]),
            FormField::make('style', __('Style'))->type('select', ['primary' => __('Primary'), 'secondary' => __('Outlined'), 'link' => __('Link')]),
            FormField::make('new_tab', __('Open in a new tab'))->type('toggle'),
            FormField::make('align', __('Alignment'))->type('select', ['left' => __('Left'), 'center' => __('Centre'), 'right' => __('Right')]),
        ];
    }
}
