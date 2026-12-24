<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class TabsSection extends SectionType
{
    public function code(): string
    {
        return 'tabs';
    }

    public function label(): string
    {
        return __('Tabs');
    }

    public function group(): string
    {
        return __('Layout');
    }

    public function icon(): string
    {
        return '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="M12 5v4h9"/>';
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/tabs';
    }

    public function slots(): Slots
    {
        return new Slots('titles', "\n", __('Tab'));
    }

    public function defaults(): array
    {
        return ['titles' => __('First tab')."\n".__('Second tab'), 'align' => 'left'];
    }

    public function fields(): array
    {
        return [
            FormField::make('titles', __('Tabs'))->type('textarea')->rules(['required', 'string', 'max:1000'])->comment(__('One title a line. Each tab holds its own elements.')),
            FormField::make('align', __('Alignment'))->type('select', ['left' => __('Left'), 'center' => __('Centre'), 'right' => __('Right')])->rules(['required']),
        ];
    }
}
