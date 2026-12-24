<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Block;

use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Cosmos\Cms\UI\Section\SectionType;
use Cosmos\Cms\UI\Section\SectionTypes;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

final class SectionList extends Template
{
    public function __construct(
        FileResolver $files,
        TemplateEngine $engine,
        private readonly SectionRepository $sections,
        private readonly SectionTypes $types,
    ) {
        parent::__construct($files, $engine);
        $this->template = 'Cosmos_Cms::sections';
    }

    /** @return list<Section> */
    public function getSections(): array
    {
        return $this->sections->forPage((int) $this->getData('page_id'));
    }

    /** @return array<string, SectionType> */
    public function getTypes(): array
    {
        return $this->types->all();
    }

    public function typeLabel(Section $section): string
    {
        return $this->types->find($section->type())?->label() ?? $section->type();
    }

    public function isKnown(Section $section): bool
    {
        return $this->types->find($section->type()) !== null;
    }
}
