<?php

declare(strict_types=1);

namespace Cosmos\Cms\Domain\Repository;

use Cosmos\Cms\Domain\Model\Section;

interface SectionRepository
{
    public function find(int $id): ?Section;

    /** @return list<Section> in the order of the page */
    public function forPage(int $pageId): array;

    public function save(Section $section): Section;

    public function delete(int $id): void;
}
