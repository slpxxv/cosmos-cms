<?php

declare(strict_types=1);

namespace Cosmos\Cms\Domain\Repository;

use Cosmos\Cms\Domain\Model\Block;

interface BlockRepository
{
    public function find(int $id): ?Block;

    public function findByCode(string $code): ?Block;

    public function save(Block $block): Block;

    public function delete(int $id): void;
}
