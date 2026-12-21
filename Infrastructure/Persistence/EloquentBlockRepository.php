<?php

declare(strict_types=1);

namespace Cosmos\Cms\Infrastructure\Persistence;

use Cosmos\Cms\Domain\Model\Block;
use Cosmos\Cms\Domain\Repository\BlockRepository;

final class EloquentBlockRepository implements BlockRepository
{
    public function find(int $id): ?Block
    {
        return $this->toDomain(BlockRecord::query()->find($id));
    }

    public function findByCode(string $code): ?Block
    {
        return $this->toDomain(BlockRecord::query()->where('code', $code)->first());
    }

    public function save(Block $block): Block
    {
        $record = $block->id() === null ? new BlockRecord : BlockRecord::query()->findOrFail($block->id());
        $data = $block->snapshot();
        unset($data['id']);
        $record->fill($data)->save();

        return $this->toDomain($record);
    }

    public function delete(int $id): void
    {
        BlockRecord::query()->find($id)?->delete();
    }

    private function toDomain(?BlockRecord $record): ?Block
    {
        return $record === null ? null : Block::fromSnapshot([
            'id' => $record->id, 'code' => $record->code, 'title' => $record->title,
            'content' => $record->content, 'is_active' => $record->is_active,
        ]);
    }
}
