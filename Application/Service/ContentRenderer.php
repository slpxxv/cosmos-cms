<?php

declare(strict_types=1);

namespace Cosmos\Cms\Application\Service;

use Cosmos\Cms\Domain\Model\Block;
use Cosmos\Cms\Domain\Repository\BlockRepository;
use Cosmos\Framework\PageCache\PageTags;

/**
 * Content is HTML written by trusted administrators and is printed as it is.
 * {{block code}} inserts a block; a block cannot insert another one.
 */
final class ContentRenderer
{
    private const string PLACEHOLDER = '/\{\{\s*block\s+([a-z0-9_-]+)\s*\}\}/';

    /** @var array<string, ?Block> blocks read ahead by preload() */
    private array $loaded = [];

    public function __construct(
        private readonly BlockRepository $blocks,
        private readonly PageTags $tags,
    ) {}

    /** @return list<string> codes of the blocks that the content inserts */
    public static function codes(string $content): array
    {
        preg_match_all(self::PLACEHOLDER, $content, $matches);

        return array_values(array_unique($matches[1]));
    }

    public function render(string $content): string
    {
        $blocks = $this->loaded + $this->read(array_values(array_filter(
            self::codes($content),
            fn (string $code) => ! array_key_exists($code, $this->loaded),
        )));

        return (string) preg_replace_callback(
            self::PLACEHOLDER,
            fn (array $match) => array_key_exists($match[1], $blocks) ? $this->html($blocks[$match[1]]) : $this->block($match[1]),
            $content,
        );
    }

    /** '' for a missing or disabled block. */
    public function block(string $code): string
    {
        if (array_key_exists($code, $this->loaded)) {
            return $this->html($this->loaded[$code]);
        }
        // Before reading, so that a change made meanwhile is not cached over.
        $this->tags->add("cms_block:{$code}");

        return $this->html($this->blocks->findByCode($code));
    }

    /**
     * Reads the blocks of one page at once; block() then uses them for as long as this object lives.
     *
     * @param  list<string>  $codes
     */
    public function preload(array $codes): void
    {
        $this->loaded = $this->read($codes) + $this->loaded;
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, ?Block> empty when the repository can only read one by one
     */
    private function read(array $codes): array
    {
        if ($codes === [] || ! method_exists($this->blocks, 'findManyByCode')) {
            return [];
        }
        // Before reading, so that a change made meanwhile is not cached over.
        $this->tags->add(...array_map(fn (string $code) => "cms_block:{$code}", $codes));
        $found = $this->blocks->findManyByCode($codes);

        $blocks = [];
        foreach ($codes as $code) {
            $blocks[$code] = $found[$code] ?? null;
        }

        return $blocks;
    }

    private function html(?Block $block): string
    {
        return $block?->isActive() ? $block->content() : '';
    }
}
