<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Http;

use Cosmos\Cms\Domain\Model\Page;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page as Result;

/**
 * Layout handles: cms_page_view, and cms_page_view_<address> ("/" becomes "_")
 * for a theme that changes one page only.
 */
final class PageView
{
    /** @param list<Section>|null $sections instead of the saved ones */
    public static function make(Page $page, ?array $sections = null): Result
    {
        $sections ??= array_values(array_filter(
            app(SectionRepository::class)->forPage((int) $page->id()),
            fn (Section $section) => $section->isActive(),
        ));

        $handles = ['cms_page_view', 'cms_page_view_'.str_replace('/', '_', $page->identifier())];
        if ($page->layout() !== '') {
            $handles[] = 'cms_page_layout_'.$page->layout();
        }

        return Result::make(...$handles)
            ->title($page->metaTitle() ?: $page->title())
            ->with(['page' => $page, 'sections' => $sections])
            ->tap(function (Layout $layout) use ($page): void {
                if ($page->metaDescription() !== '') {
                    $layout->head()->meta['description'] = $page->metaDescription();
                }
                if (! $page->isIndexed()) {
                    $layout->head()->meta['robots'] = 'noindex, follow';
                }
            })
            ->tag("cms_pages:{$page->id()}")
            ->cacheable();
    }
}
