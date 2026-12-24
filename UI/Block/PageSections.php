<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Block;

use Cosmos\Cms\Application\Service\ContentRenderer;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\UI\Section\SectionTypes;
use Cosmos\Framework\PageCache\PageTags;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;
use Cosmos\Media\UI\Block\Image;
use Illuminate\Contracts\Container\Container;

final class PageSections extends Template
{
    /** @var list<Section> */
    private array $sections = [];

    public function __construct(
        FileResolver $files,
        TemplateEngine $engine,
        private readonly SectionTypes $types,
        private readonly ContentRenderer $renderer,
        private readonly PageTags $tags,
        private readonly Container $container,
    ) {
        parent::__construct($files, $engine);
    }

    public function isPreview(): bool
    {
        return $this->pageData('cms_preview') === true;
    }

    public function content(string $html): string
    {
        return $this->renderer->render($html);
    }

    public function cmsBlock(string $code): string
    {
        return $code === '' ? '' : $this->renderer->block($code);
    }

    public function image(int $id): string
    {
        if ($id === 0) {
            return '';
        }
        $this->tags->add("media:{$id}");

        return trim($this->container->make(Image::class)->setData(['media_id' => $id])->toHtml());
    }

    /** Elements of the columns that a narrower layout no longer has are shown in the last one. */
    public function column(Section $row, int $column, int $columns): string
    {
        $html = '';
        foreach ($row->children() as $index => $child) {
            if (min($child->column(), $columns - 1) === $column && $child->isActive()) {
                $html .= $this->mark($this->draw($child, $index), $child);
            }
        }

        return $html;
    }

    protected function renderHtml(): string
    {
        $this->sections = array_values(array_filter(
            (array) $this->pageData('sections', []),
            fn (Section $section) => $this->types->find($section->type()) !== null,
        ));
        $html = '';
        foreach ($this->sections as $index => $section) {
            $drawn = $this->draw($section, $index);
            if (! $this->types->find($section->type())->isStandalone()) {
                $drawn = $this->engine->render($this->files->template('Cosmos_Cms::section/wrapper'), [
                    'section' => $section, 'sections' => $this->sections, 'index' => $index, 'block' => $this, 'html' => $drawn,
                ]);
            }
            $html .= $this->mark($drawn, $section);
        }

        return $html;
    }

    private function draw(Section $section, int $index): string
    {
        $type = $this->types->find($section->type());

        return $type === null ? '' : trim($this->engine->render($this->files->template($type->template()), [
            'section' => $section, 'sections' => $this->sections, 'index' => $index, 'block' => $this,
        ]));
    }

    private function mark(string $html, Section $section): string
    {
        if (! $this->isPreview()) {
            return $html;
        }
        if (! str_starts_with(ltrim($html), '<')) {
            $html = '<div>'.e($section->name()).'</div>';
        }

        return (string) preg_replace('/<([a-z][a-z0-9-]*)/i', '<$1 data-cms-id="'.e($section->anchor()).'"', $html, 1);
    }
}
