<?php

declare(strict_types=1);

namespace Cosmos\Cms\Application\Service;

use Cosmos\Cms\Domain\Exception\InvalidContent;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Illuminate\Database\ConnectionInterface;

final readonly class SaveSection
{
    public function __construct(
        private PageRepository $pages,
        private SectionRepository $sections,
        private ConnectionInterface $db,
    ) {}

    /** @param array<string, mixed> $data */
    public function handle(?int $id, int $pageId, string $type, string $name, string $anchor, array $data, bool $active = true): Section
    {
        $data = array_map(fn (mixed $value) => is_string($value) ? str_replace("\r\n", "\n", $value) : $value, $data);

        return $this->db->transaction(function () use ($id, $pageId, $type, $name, $anchor, $data, $active): Section {
            if ($this->pages->find($pageId) === null) {
                throw new InvalidContent('Page not found.');
            }
            $siblings = $this->sections->forPage($pageId);
            if ($id === null) {
                $last = $siblings === [] ? 0 : end($siblings)->position();
                $section = new Section(null, $pageId, $type, $name, $anchor, $data, $last + 1, $active);
            } else {
                $section = $this->sections->find($id) ?? throw new InvalidContent('Section not found.');
                if ($section->pageId() !== $pageId) {
                    throw new InvalidContent('The section belongs to another page.');
                }
                $section->update($name, $anchor, $data, $active);
            }
            foreach ($siblings as $sibling) {
                if ($sibling->id() !== $id && $sibling->anchor() === $section->anchor()) {
                    throw new InvalidContent(sprintf('Another section of this page already uses "#%s".', $section->anchor()));
                }
            }

            return $this->sections->save($section);
        });
    }
}
