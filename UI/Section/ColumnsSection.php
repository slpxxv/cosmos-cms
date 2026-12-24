<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class ColumnsSection extends SectionType
{
    public function code(): string
    {
        return 'columns';
    }

    public function label(): string
    {
        return __('Columns');
    }

    public function group(): string
    {
        return __('Layout');
    }

    public function icon(): string
    {
        return '<rect x="4" y="4" width="16" height="16" rx="1"/><path fill="currentColor" d="M4 4h8v16H4z"/>';
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/columns';
    }

    public function slots(): Slots
    {
        return new Slots('layout', label: __('Column'));
    }

    public function defaults(): array
    {
        return ['layout' => '1-1', 'gap' => 'medium'];
    }

    public function fields(): array
    {
        return [
            FormField::make('layout', __('Columns'))->type('select', ['1-1' => '1/2 + 1/2', '1-2' => '1/3 + 2/3', '2-1' => '2/3 + 1/3', '1-1-1' => '1/3 + 1/3 + 1/3', '1-1-1-1' => '1/4 + 1/4 + 1/4 + 1/4'])->rules(['required'])->comment(__('Columns stack on small screens.')),
            FormField::make('gap', __('Gap'))->type('select', ['none' => __('None'), 'small' => __('Small'), 'medium' => __('Medium'), 'large' => __('Large')])->rules(['required']),
        ];
    }
}
