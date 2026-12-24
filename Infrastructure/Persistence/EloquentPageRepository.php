<?php

declare(strict_types=1);

namespace Cosmos\Cms\Infrastructure\Persistence;

use Cosmos\Cms\Domain\Model\Page;
use Cosmos\Cms\Domain\Repository\PageRepository;

final class EloquentPageRepository implements PageRepository
{
    public function find(int $id): ?Page
    {
        return $this->toDomain(PageRecord::query()->find($id));
    }

    public function findByIdentifier(string $identifier): ?Page
    {
        return $this->toDomain(PageRecord::query()->where('identifier', $identifier)->first());
    }

    public function activeIds(array $ids): array
    {
        return PageRecord::query()->whereKey($ids)->where('is_active', true)->where('is_indexed', true)->pluck('id')->all();
    }

    public function save(Page $page): Page
    {
        $record = $page->id() === null ? new PageRecord : PageRecord::query()->findOrFail($page->id());
        $data = $page->snapshot();
        unset($data['id']);
        $record->fill($data)->save();

        return $this->toDomain($record);
    }

    public function delete(int $id): void
    {
        PageRecord::query()->find($id)?->delete();
    }

    private function toDomain(?PageRecord $record): ?Page
    {
        return $record === null ? null : Page::fromSnapshot([
            'id' => $record->id, 'title' => $record->title, 'identifier' => $record->identifier, 'content' => $record->content,
            'meta_title' => (string) $record->meta_title, 'meta_description' => (string) $record->meta_description,
            'is_active' => $record->is_active, 'is_indexed' => $record->is_indexed, 'layout' => (string) $record->layout, 'heading' => (string) $record->heading,
        ]);
    }
}
