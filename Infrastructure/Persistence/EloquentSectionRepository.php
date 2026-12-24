<?php

declare(strict_types=1);

namespace Cosmos\Cms\Infrastructure\Persistence;

use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Cosmos\Framework\Cache\CacheManager;
use Illuminate\Database\ConnectionInterface;

final readonly class EloquentSectionRepository implements SectionRepository
{
    public function __construct(private CacheManager $cache, private ConnectionInterface $db) {}

    public function forPage(int $pageId): array
    {
        $children = [];
        foreach (SectionRecord::query()->where('page_id', $pageId)->orderBy('position')->orderBy('id')->get() as $record) {
            $children[(int) $record->parent_id][] = $record;
        }

        return $this->build($children, 0);
    }

    public function replace(int $pageId, array $sections): void
    {
        $this->db->transaction(function () use ($pageId, $sections): void {
            SectionRecord::query()->where('page_id', $pageId)->delete();
            $this->insert($pageId, null, $sections);
            $this->db->afterCommit(fn () => $this->cache->flushTags("cms_pages:{$pageId}"));
        });
    }

    /** @param list<Section> $sections */
    private function insert(int $pageId, ?int $parentId, array $sections): void
    {
        foreach ($sections as $position => $section) {
            $record = SectionRecord::query()->create([
                'page_id' => $pageId, 'parent_id' => $parentId, 'column_index' => $section->column(), 'position' => $position + 1,
                'type' => $section->type(), 'name' => $section->name(), 'anchor' => $section->anchor(),
                'data' => $section->data(), 'is_active' => $section->isActive(),
            ]);
            $this->insert($pageId, (int) $record->id, $section->children());
        }
    }

    /**
     * @param  array<int, list<SectionRecord>>  $children
     * @return list<Section>
     */
    private function build(array $children, int $parentId): array
    {
        return array_map(fn (SectionRecord $record) => new Section(
            $record->type, $record->name, $record->anchor, (array) $record->data, $record->is_active, (int) $record->column_index,
            $this->build($children, (int) $record->id),
        ), $children[$parentId] ?? []);
    }
}
