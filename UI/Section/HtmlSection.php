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
        return __('HTML code');
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/html';
    }

    public function fields(): array
    {
        return [
            FormField::make('content', __('HTML'))->type('code')->rules(['nullable', 'string'])->comment(__('Printed as it is, scripts included. Scripts run on the page, not in the editor after a change.')),
        ];
    }
}
