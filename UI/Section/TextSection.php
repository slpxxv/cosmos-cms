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

    public function template(): string
    {
        return 'Cosmos_Cms::section/text';
    }

    public function fields(): array
    {
        return [
            FormField::make('heading', __('Heading'))->rules(['nullable', 'string', 'max:191']),
            FormField::make('content', __('Content'))->type('textarea')->rules(['nullable', 'string'])
                ->comment(__('HTML. Insert a block with {{block code}}.')),
        ];
    }
}
