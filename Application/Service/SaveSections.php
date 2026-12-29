<?php

declare(strict_types=1);

namespace Cosmos\Cms\Application\Service;

use Cosmos\Cms\Domain\Exception\InvalidContent;
use Cosmos\Cms\Domain\Exception\PageChanged;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Illuminate\Database\ConnectionInterface;

final readonly class SaveSections
{
    public function __construct(
        private PageRepository $pages,
        private SectionRepository $sections,
        private ConnectionInterface $db,
    ) {}

    /** @param list<Section> $sections */
    public static function revision(array $sections): string
    {
        return hash('sha256', (string) json_encode(array_map(fn (Section $section) => $section->snapshot(), $sections)));
    }

    /**
     * Replaces everything on the page at once.
     *
     * @param  list<Section>  $sections
     * @param  ?string  $revision  what the editor started from; null skips the check
     * @return string the new revision
     */
    public function handle(int $pageId, array $sections, ?string $revision = null): string
    {
        $anchors = [];
        foreach ($sections as $section) {
            $section->assertValid();
            foreach ($section->flatten() as $item) {
                if (isset($anchors[$item->anchor()])) {
                    throw InvalidContent::because('Two elements use the anchor "#:anchor".', ['anchor' => $item->anchor()]);
                }
                $anchors[$item->anchor()] = true;
            }
        }

        return $this->db->transaction(function () use ($pageId, $sections, $revision): string {
            if ($this->pages->find($pageId) === null) {
                throw InvalidContent::because('Page not found.');
            }
            if ($revision !== null && ! hash_equals(self::revision($this->sections->forPage($pageId)), $revision)) {
                throw PageChanged::because('This page was changed in another window.');
            }
            $this->sections->replace($pageId, $sections);

            return self::revision($this->sections->forPage($pageId));
        });
    }
}
