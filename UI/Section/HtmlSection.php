<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class HtmlSection extends SectionType
{
    public function code(): string
    {
        return 'html';
    }

    public function label(): string
    {
        return __('HTML Code');
    }

    public function icon(): string
    {
        return '<path d="m8 7-5 5 5 5M16 7l5 5-5 5"/>';
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/html';
    }

    public function fields(): array
    {
        return [
            FormField::make('content', __('HTML'))->type('code')->rules(['nullable', 'string'])->comment(__('Printed as it is, scripts included. Insert a block with {{block code}}.')),
        ];
    }
}
