<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Cms\Infrastructure\Persistence\BlockRecord;

final class BlockSection extends SectionType
{
    public function code(): string
    {
        return 'block';
    }

    public function label(): string
    {
        return __('Block');
    }

    public function icon(): string
    {
        return '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9zM4 7.5l8 4.5 8-4.5M12 12v9"/>';
    }

    public function group(): string
    {
        return __('Add content');
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/block';
    }

    public function fields(): array
    {
        return [
            FormField::make('code', __('Block'))->type('select', BlockRecord::query()->orderBy('title')->pluck('title', 'code')->all())->rules(['required']),
        ];
    }
}
