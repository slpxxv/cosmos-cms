<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class DividerSection extends SectionType
{
    public function code(): string
    {
        return 'divider';
    }

    public function label(): string
    {
        return __('Divider');
    }

    public function icon(): string
    {
        return '<path d="M4 12h16"/>';
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/divider';
    }

    public function defaults(): array
    {
        return ['style' => 'line', 'size' => 'medium'];
    }

    public function fields(): array
    {
        return [
            FormField::make('style', __('Style'))->type('select', ['line' => __('Line'), 'space' => __('Empty space')]),
            FormField::make('size', __('Size'))->type('select', ['small' => __('Small'), 'medium' => __('Medium'), 'large' => __('Large')]),
        ];
    }
}
