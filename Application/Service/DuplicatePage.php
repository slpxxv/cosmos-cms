<?php

declare(strict_types=1);

namespace Cosmos\Cms\Application\Service;

use Cosmos\Cms\Domain\Exception\InvalidContent;
use Cosmos\Cms\Domain\Model\Page;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Illuminate\Database\ConnectionInterface;

final readonly class DuplicatePage
{
    public function __construct(
        private PageRepository $pages,
        private SectionRepository $sections,
        private SavePage $savePage,
        private SaveSections $saveSections,
        private ConnectionInterface $db,
    ) {}

    /** The copy is disabled and gets an address of its own. */
    public function handle(int $id): Page
    {
        $page = $this->pages->find($id) ?? throw InvalidContent::because('Page not found.');
        $base = mb_substr($page->identifier(), 0, 180).'-copy';
        for ($n = 2, $identifier = $base; $this->pages->findByIdentifier($identifier) !== null; $n++) {
            $identifier = "{$base}-{$n}";
        }

        return $this->db->transaction(function () use ($page, $id, $identifier): Page {
            $copy = $this->savePage->handle(null, ['identifier' => $identifier, 'is_active' => false] + $page->snapshot());
            $this->saveSections->handle((int) $copy->id(), $this->sections->forPage($id));

            return $copy;
        });
    }
}
