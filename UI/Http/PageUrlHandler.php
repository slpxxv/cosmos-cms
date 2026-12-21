<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Http;

use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Seo\Application\Sitemap\SitemapFilter;
use Cosmos\UrlRewrite\UI\Http\UrlHandler;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;

final readonly class PageUrlHandler implements SitemapFilter, UrlHandler
{
    public function __construct(private PageRepository $pages) {}

    public function handle(Request $request, int $entityId): Responsable
    {
        $page = $this->pages->find($entityId);
        abort_unless($page?->isActive() === true, 404);

        return PageView::make($page);
    }

    public function sitemapIds(array $entityIds): array
    {
        return $this->pages->activeIds($entityIds);
    }
}
