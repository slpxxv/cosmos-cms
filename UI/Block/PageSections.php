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
use Cosmos\Media\Domain\Model\Media;
use Cosmos\Media\Domain\Repository\MediaRepository;
use Cosmos\Media\UI\Block\Image;
use Illuminate\Contracts\Container\Container;

final class PageSections extends Template
{
    /** @var list<Section> */
    private array $sections = [];

    /** @var array<int, Media> media read ahead for the whole page */
    private array $preloaded = [];

    public function __construct(
        FileResolver $files,
        TemplateEngine $engine,
        private readonly SectionTypes $types,
        private readonly ContentRenderer $renderer,
        private readonly PageTags $tags,
        private readonly Container $container,
        private readonly MediaRepository $media,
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

        return trim($this->container->make(Image::class)->setData(['media_id' => $id, 'media' => $this->preloaded[$id] ?? null])->toHtml());
    }

    /** Elements of the places that the parent no longer has are shown in the last one. */
    public function column(Section $parent, int $column = 0, int $columns = 1): string
    {
        $html = '';
        foreach ($parent->children() as $index => $child) {
            if (min($child->column(), $columns - 1) === $column && $child->isActive()) {
                $html .= $this->mark($this->draw($child, $index), $child);
            }
        }

        return $html;
    }

    /** Marks a place for the builder; "x" when its elements stand side by side. */
    public function slot(int $column = 0, string $flow = 'y'): string
    {
        return $this->isPreview() ? sprintf(' data-cms-column="%d" data-cms-flow="%s"', $column, $flow) : '';
    }

    /** Lets the builder change the text of a field on the page itself. */
    public function editable(Section $section, string $field): string
    {
        return $this->isPreview() && ! str_contains($section->text($field), '{{') ? ' data-cms-edit="'.e($field).'"' : '';
    }

    public function colours(Section $section): string
    {
        $style = '';
        foreach (['background', 'color'] as $property) {
            if (preg_match('/^#[0-9a-f]{6}$/i', $section->text($property)) === 1) {
                $style .= "{$property}:{$section->text($property)};";
            }
        }

        return $style === '' ? '' : ' style="'.$style.'"';
    }

    /** @return non-empty-list<string> */
    public function slots(Section $section): array
    {
        return $this->types->find($section->type())?->slots()?->parts($section) ?? [''];
    }

    protected function renderHtml(): string
    {
        $this->sections = array_values(array_filter(
            (array) $this->pageData('sections', []),
            fn (Section $section) => $this->types->find($section->type()) !== null,
        ));
        $this->preload($this->sections);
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

    /**
     * Reads the images and blocks of all elements at once, instead of one by one while they are drawn.
     *
     * @param  list<Section>  $sections
     */
    private function preload(array $sections): void
    {
        $images = $codes = [];
        $this->collect($sections, $images, $codes);
        $this->renderer->preload(array_values(array_unique($codes)));

        $images = array_values(array_unique($images));
        if ($images !== [] && method_exists($this->media, 'findMany')) {
            // Before reading, so that a change made meanwhile is not cached over.
            $this->tags->add(...array_map(fn (int $id) => "media:{$id}", $images));
            $this->preloaded = $this->media->findMany($images);
        }
    }

    /**
     * @param  list<Section>  $sections
     * @param  list<int>  $images
     * @param  list<string>  $codes
     */
    private function collect(array $sections, array &$images, array &$codes): void
    {
        foreach ($sections as $section) {
            if (($id = (int) $section->text('media_id')) > 0) {
                $images[] = $id;
            }
            if ($section->type() === 'block' && $section->text('code') !== '') {
                $codes[] = $section->text('code');
            }
            foreach (array_keys($section->data()) as $key) {
                array_push($codes, ...ContentRenderer::codes($section->text((string) $key)));
            }
            $this->collect(array_values(array_filter($section->children(), fn (Section $child) => $child->isActive())), $images, $codes);
        }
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
