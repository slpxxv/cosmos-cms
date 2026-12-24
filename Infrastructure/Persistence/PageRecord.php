<?php

declare(strict_types=1);

namespace Cosmos\Cms\Infrastructure\Persistence;

use Cosmos\Framework\PageCache\FlushesPageCache;
use Illuminate\Database\Eloquent\Model;

final class PageRecord extends Model
{
    use FlushesPageCache;

    protected $table = 'cms_pages';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_indexed' => 'boolean'];
    }

    public function pageCacheTags(): array
    {
        // The sitemap lists published pages only.
        return ["cms_pages:{$this->getKey()}", 'sitemap'];
    }
}
