<?php

declare(strict_types=1);

namespace Cosmos\Cms\Infrastructure\Persistence;

use Cosmos\Framework\PageCache\FlushesPageCache;
use Illuminate\Database\Eloquent\Model;

final class BlockRecord extends Model
{
    use FlushesPageCache;

    protected $table = 'cms_blocks';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function pageCacheTags(): array
    {
        // Also the previous code, when it was renamed.
        return array_values(array_unique(array_filter([
            "cms_block:{$this->code}",
            isset($this->getPrevious()['code']) ? 'cms_block:'.$this->getPrevious()['code'] : null,
        ])));
    }
}
