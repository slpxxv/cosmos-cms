<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class RowSection extends SectionType
{
    public function code(): string
    {
        return 'row';
    }

    public function label(): string
    {
        return __('Row');
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/row';
    }

    public function group(): string
    {
        return __('Layout');
    }

    public function isContainer(): bool
    {
        return true;
    }

    public function defaults(): array
    {
        return ['layout' => '1-1', 'gap' => 'medium', 'padding' => 'none'];
    }

    public function fields(): array
    {
        return [
            FormField::make('layout', __('Columns'))->type('select', ['1' => '1', '1-1' => '1/2 + 1/2', '1-2' => '1/3 + 2/3', '2-1' => '2/3 + 1/3', '1-1-1' => '1/3 + 1/3 + 1/3', '1-1-1-1' => '1/4 + 1/4 + 1/4 + 1/4'])->rules(['required'])
                ->comment(__('Columns stack on small screens.')),
            FormField::make('gap', __('Gap'))->type('select', ['none' => __('None'), 'small' => __('Small'), 'medium' => __('Medium'), 'large' => __('Large')])->rules(['required']),
            FormField::make('padding', __('Padding'))->type('select', ['none' => __('None'), 'small' => __('Small'), 'medium' => __('Medium'), 'large' => __('Large')])->rules(['required']),
            FormField::make('background', __('Background'))->type('color'),
            FormField::make('color', __('Text colour'))->type('color'),
        ];
    }
}
