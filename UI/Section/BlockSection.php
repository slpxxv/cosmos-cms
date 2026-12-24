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
        return __('CMS block');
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
