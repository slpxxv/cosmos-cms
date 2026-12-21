<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Grid;

use Cosmos\Backend\UI\Grid\Column;
use Cosmos\Backend\UI\Grid\GridDefinition;
use Cosmos\Cms\Infrastructure\Persistence\BlockRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class BlocksGrid extends GridDefinition
{
    public function query(): Builder
    {
        return BlockRecord::query();
    }

    public function columns(): array
    {
        return [
            Column::make('title', __('Title'))->sortable()->filter(),
            Column::make('code', __('Code'))->sortable()->filter(),
            Column::make('is_active', __('Status'))->sortable()->badge([1 => [__('Published'), 'ok'], 0 => [__('Hidden'), 'off']]),
            Column::make('updated_at', __('Updated'))->sortable()->datetime(),
        ];
    }

    public function searchable(): array
    {
        return ['title', 'code'];
    }

    public function rowUrl(Model $row): ?string
    {
        return route('admin.cms-blocks.edit', $row);
    }
}
