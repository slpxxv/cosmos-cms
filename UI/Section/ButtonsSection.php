<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class ButtonsSection extends SectionType
{
    public function code(): string
    {
        return 'buttons';
    }

    public function label(): string
    {
        return __('Buttons');
    }

    public function group(): string
    {
        return __('Elements');
    }

    public function icon(): string
    {
        return '<rect x="3" y="7" width="18" height="10" rx="1"/><path d="M11 12h6M15 10l2 2-2 2"/>';
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/buttons';
    }

    public function slots(): Slots
    {
        return new Slots(accepts: ['button'], starts: ['button']);
    }

    public function defaults(): array
    {
        return ['align' => 'left'];
    }

    public function fields(): array
    {
        return [
            FormField::make('align', __('Alignment'))->type('select', ['left' => __('Left'), 'center' => __('Centre'), 'right' => __('Right')])->rules(['required']),
        ];
    }
}
