<?php

declare(strict_types=1);

namespace Cosmos\Cms\Application\Service;

use Cosmos\Cms\Domain\Exception\InvalidContent;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Illuminate\Database\ConnectionInterface;

final readonly class ArrangeSections
{
    public function __construct(private SectionRepository $sections, private ConnectionInterface $db) {}

    /** @param int $by -1 moves the section one place up, 1 one place down */
    public function move(int $id, int $by): void
    {
        $this->db->transaction(function () use ($id, $by): void {
            $list = $this->sections->forPage($this->section($id)->pageId());
            $from = array_search($id, array_map(fn (Section $section) => $section->id(), $list), true);
            $to = max(0, min(count($list) - 1, $from + $by));
            array_splice($list, $to, 0, array_splice($list, $from, 1));

            foreach ($list as $index => $section) {
                if ($section->position() !== $index + 1) {
                    $section->placeAt($index + 1);
                    $this->sections->save($section);
                }
            }
        });
    }

    public function toggle(int $id): Section
    {
        $section = $this->section($id);
        $section->activate(! $section->isActive());

        return $this->sections->save($section);
    }

    private function section(int $id): Section
    {
        return $this->sections->find($id) ?? throw new InvalidContent('Section not found.');
    }
}
