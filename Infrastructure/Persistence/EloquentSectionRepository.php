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
            $this->insert($pageId, $sections);
            $this->db->afterCommit(fn () => $this->cache->flushTags("cms_pages:{$pageId}"));
        });
    }

    /**
     * One insert for each depth of nesting; the children need the IDs of their parents.
     *
     * @param  list<Section>  $sections
     */
    private function insert(int $pageId, array $sections): void
    {
        $level = array_map(fn (Section $section, int $index) => [null, $index + 1, $section], $sections, array_keys($sections));

        while ($level !== []) {
            $rows = [];
            foreach ($level as [$parentId, $position, $section]) {
                $record = new SectionRecord([
                    'page_id' => $pageId, 'parent_id' => $parentId, 'column_index' => $section->column(), 'position' => $position,
                    'type' => $section->type(), 'name' => $section->name(), 'anchor' => $section->anchor(),
                    'data' => $section->data(), 'is_active' => $section->isActive(),
                ]);
                $record->updateTimestamps();
                $rows[] = $record->getAttributes();
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                SectionRecord::query()->insert($chunk);
            }

            $parents = array_filter($level, fn (array $item) => $item[2]->children() !== []);
            if ($parents === []) {
                return;
            }

            $ids = [];
            foreach (SectionRecord::query()->where('page_id', $pageId)->get(['id', 'parent_id', 'position']) as $record) {
                $ids[(int) $record->parent_id][(int) $record->position] = (int) $record->id;
            }

            $level = [];
            foreach ($parents as [$parentId, $position, $section]) {
                foreach ($section->children() as $index => $child) {
                    $level[] = [$ids[(int) $parentId][$position], $index + 1, $child];
                }
            }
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
