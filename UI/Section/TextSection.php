<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class TextSection extends SectionType
{
    public function code(): string
    {
        return 'text';
    }

    public function label(): string
    {
        return __('Text');
    }

    public function icon(): string
    {
        return '<path d="M5 6h14M12 6v13"/>';
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/text';
    }

    public function defaults(): array
    {
        return ['content' => '<p>'.__('Write something here.').'</p>', 'align' => 'left'];
    }

    public function fields(): array
    {
        return [
            FormField::make('content', __('Content'))->type('richtext')->rules(['nullable', 'string'])
                ->comment(__('Insert a block with {{block code}}.')),
            FormField::make('align', __('Alignment'))->type('select', ['left' => __('Left'), 'center' => __('Centre'), 'right' => __('Right')]),
        ];
    }
}
