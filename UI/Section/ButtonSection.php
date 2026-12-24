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

    public function icon(): string
    {
        return '<rect x="3" y="7" width="18" height="10" rx="1"/><path d="M11 12h6M15 10l2 2-2 2"/>';
    }

    public function isListed(): bool
    {
        return false;
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/button';
    }

    public function defaults(): array
    {
        return ['label' => __('Button'), 'link' => '#', 'style' => 'primary'];
    }

    public function fields(): array
    {
        return [
            FormField::make('label', __('Label'))->rules(['required', 'string', 'max:191']),
            FormField::make('link', __('Link'))->rules(['required', 'string', 'max:500', self::LINK]),
            FormField::make('style', __('Style'))->type('select', ['primary' => __('Primary'), 'secondary' => __('Outlined'), 'link' => __('Link')]),
            FormField::make('new_tab', __('Open in a new tab'))->type('toggle'),
        ];
    }
}
