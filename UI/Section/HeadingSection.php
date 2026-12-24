<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class HeadingSection extends SectionType
{
    public function code(): string
    {
        return 'heading';
    }

    public function label(): string
    {
        return __('Heading');
    }

    public function icon(): string
    {
        return '<path d="M6 5v14M18 5v14M6 12h12"/>';
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/heading';
    }

    public function defaults(): array
    {
        return ['text' => __('Heading'), 'level' => 'h2', 'align' => 'left'];
    }

    public function fields(): array
    {
        return [
            FormField::make('text', __('Text'))->rules(['required', 'string', 'max:255']),
            FormField::make('level', __('Level'))->type('select', ['h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4'])->rules(['required']),
            FormField::make('align', __('Alignment'))->type('select', ['left' => __('Left'), 'center' => __('Centre'), 'right' => __('Right')]),
        ];
    }
}
