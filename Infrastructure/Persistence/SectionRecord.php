<?php

declare(strict_types=1);

namespace Cosmos\Cms\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

final class SectionRecord extends Model
{
    protected $table = 'cms_sections';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'page_id' => 'integer', 'parent_id' => 'integer', 'column_index' => 'integer', 'position' => 'integer',
            'is_active' => 'boolean', 'data' => 'array',
        ];
    }
}
