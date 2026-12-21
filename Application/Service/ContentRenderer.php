<?php

declare(strict_types=1);

namespace Cosmos\Cms\Application\Service;

use Cosmos\Cms\Domain\Repository\BlockRepository;
use Cosmos\Framework\PageCache\PageTags;

/**
 * Content is HTML written by trusted administrators and is printed as it is.
 * {{block code}} inserts a block; a block cannot insert another one.
 */
final readonly class ContentRenderer
{
    private const string PLACEHOLDER = '/\{\{\s*block\s+([a-z0-9_-]+)\s*\}\}/';

    public function __construct(
        private BlockRepository $blocks,
        private PageTags $tags,
    ) {}

    public function render(string $content): string
    {
        return (string) preg_replace_callback(self::PLACEHOLDER, fn (array $match) => $this->block($match[1]), $content);
    }

    /** '' for a missing or disabled block. */
    public function block(string $code): string
    {
        // Before reading, so that a change made meanwhile is not cached over.
        $this->tags->add("cms_block:{$code}");
        $block = $this->blocks->findByCode($code);

        return $block?->isActive() ? $block->content() : '';
    }
}
