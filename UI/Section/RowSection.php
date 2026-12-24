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

    public function group(): string
    {
        return __('Layout');
    }

    public function icon(): string
    {
        return '<rect x="3" y="7" width="18" height="10" rx="1"/>';
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/row';
    }

    public function slots(): Slots
    {
        return new Slots;
    }

    public function isTopLevel(): bool
    {
        return true;
    }

    public function defaults(): array
    {
        return ['padding' => 'medium', 'height' => 'auto', 'vertical' => 'top'];
    }

    public function fields(): array
    {
        return [
            FormField::make('padding', __('Padding'))->type('select', ['none' => __('None'), 'small' => __('Small'), 'medium' => __('Medium'), 'large' => __('Large')])->rules(['required']),
            FormField::make('height', __('Height'))->type('select', ['auto' => __('Fits the content'), 'half' => __('Half of the screen'), 'full' => __('Full screen')])->rules(['required']),
            FormField::make('vertical', __('Vertical position'))->type('select', ['top' => __('Top'), 'middle' => __('Middle'), 'bottom' => __('Bottom')])->rules(['required']),
            FormField::make('background', __('Background'))->type('color'),
            FormField::make('media_id', __('Background image'))->type('image'),
            FormField::make('color', __('Text colour'))->type('color'),
        ];
    }
}
