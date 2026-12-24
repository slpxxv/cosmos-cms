<?php

declare(strict_types=1);

namespace Cosmos\Cms\Domain\Repository;

use Cosmos\Cms\Domain\Model\Page;

interface PageRepository
{
    public function find(int $id): ?Page;

    public function findByIdentifier(string $identifier): ?Page;

    /**
     * @param  list<int>  $ids
     * @return list<int> those that are published and may be listed in search results
     */
    public function activeIds(array $ids): array;

    public function save(Page $page): Page;

    public function delete(int $id): void;
}
