<?php

declare(strict_types=1);

namespace Cosmos\Cms\Application\Service;

use Cosmos\Cms\Domain\Exception\InvalidContent;
use Cosmos\Cms\Domain\Model\Block;
use Cosmos\Cms\Domain\Repository\BlockRepository;

final readonly class SaveBlock
{
    public function __construct(private BlockRepository $blocks) {}

    /** @param array<string, mixed> $data code, title, content, is_active */
    public function handle(?int $id, array $data): Block
    {
        $values = [(string) $data['code'], (string) $data['title'], (string) ($data['content'] ?? ''), (bool) ($data['is_active'] ?? true)];
        if ($id === null) {
            $block = new Block(null, ...$values);
        } else {
            $block = $this->blocks->find($id) ?? throw InvalidContent::because('Block not found.');
            $block->update(...$values);
        }

        $holder = $this->blocks->findByCode($block->code());
        if ($holder !== null && $holder->id() !== $id) {
            throw InvalidContent::because('The code ":code" is already used.', ['code' => $block->code()]);
        }

        return $this->blocks->save($block);
    }
}
