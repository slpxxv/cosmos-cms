<?php

declare(strict_types=1);

namespace Cosmos\Cms\Infrastructure\Persistence;

use Cosmos\Framework\PageCache\FlushesPageCache;
use Illuminate\Database\Eloquent\Model;

final class SectionRecord extends Model
{
    use FlushesPageCache;

    protected $table = 'cms_sections';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['page_id' => 'integer', 'position' => 'integer', 'is_active' => 'boolean', 'data' => 'array'];
    }

    public function pageCacheTags(): array
    {
        return ["cms_pages:{$this->page_id}"];
    }
}
