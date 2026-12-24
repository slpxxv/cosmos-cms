<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Block;

use Cosmos\Cms\Application\Service\ContentRenderer;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\UI\Section\SectionTypes;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

final class PageSections extends Template
{
    public function __construct(
        FileResolver $files,
        TemplateEngine $engine,
        private readonly SectionTypes $types,
        private readonly ContentRenderer $renderer,
    ) {
        parent::__construct($files, $engine);
    }

    /** @return list<Section> */
    public function getSections(): array
    {
        return array_values(array_filter(
            (array) $this->pageData('sections', []),
            fn (Section $section) => $this->types->find($section->type()) !== null,
        ));
    }

    public function content(string $html): string
    {
        return $this->renderer->render($html);
    }

    protected function renderHtml(): string
    {
        $sections = $this->getSections();
        $html = '';
        foreach ($sections as $index => $section) {
            $html .= $this->engine->render($this->files->template($this->types->find($section->type())->template()), [
                'section' => $section, 'sections' => $sections, 'index' => $index, 'block' => $this,
            ]);
        }

        return $html;
    }
}
