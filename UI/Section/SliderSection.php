<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class SliderSection extends SectionType
{
    public function code(): string
    {
        return 'slider';
    }

    public function label(): string
    {
        return __('Slider');
    }

    public function group(): string
    {
        return __('Media');
    }

    public function icon(): string
    {
        return '<rect x="4" y="4" width="16" height="11" rx="1"/><path d="M7 19.5h2M11 19.5h2M15 19.5h2" stroke-width="2.5"/>';
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/slider';
    }

    public function slots(): Slots
    {
        return new Slots(accepts: ['banner', 'image', 'video'], starts: ['banner', 'banner']);
    }

    public function defaults(): array
    {
        return [];
    }

    public function fields(): array
    {
        return [
            FormField::make('label', __('Name for screen readers'))->rules(['nullable', 'string', 'max:191']),
        ];
    }
}
