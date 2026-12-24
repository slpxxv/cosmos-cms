<?php

declare(strict_types=1);

namespace Cosmos\Cms\Infrastructure\Persistence;

use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\SectionRepository;

final class EloquentSectionRepository implements SectionRepository
{
    public function find(int $id): ?Section
    {
        $record = SectionRecord::query()->find($id);

        return $record === null ? null : $this->toDomain($record);
    }

    public function forPage(int $pageId): array
    {
        return SectionRecord::query()->where('page_id', $pageId)->orderBy('position')->orderBy('id')->get()
            ->map(fn (SectionRecord $record) => $this->toDomain($record))->values()->all();
    }

    public function save(Section $section): Section
    {
        $record = $section->id() === null ? new SectionRecord : SectionRecord::query()->findOrFail($section->id());
        $data = $section->snapshot();
        unset($data['id']);
        $record->fill($data)->save();

        return $this->toDomain($record);
    }

    public function delete(int $id): void
    {
        SectionRecord::query()->find($id)?->delete();
    }

    private function toDomain(SectionRecord $record): Section
    {
        return Section::fromSnapshot([
            'id' => $record->id, 'page_id' => $record->page_id, 'type' => $record->type, 'name' => $record->name, 'anchor' => $record->anchor,
            'data' => (array) $record->data, 'position' => $record->position, 'is_active' => $record->is_active,
        ]);
    }
}
