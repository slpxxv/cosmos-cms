<?php

declare(strict_types=1);

namespace Cosmos\Cms\Domain\Repository;

use Cosmos\Cms\Domain\Model\Section;

interface SectionRepository
{
    /** @return list<Section> the top level of the page, with children */
    public function forPage(int $pageId): array;

    /** @param list<Section> $sections */
    public function replace(int $pageId, array $sections): void;
}
