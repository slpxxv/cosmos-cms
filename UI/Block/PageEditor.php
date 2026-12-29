<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Block;

use Cosmos\Backend\UI\Block\Widget\Form;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Backend\UI\Form\FormHandler;
use Cosmos\Cms\Application\Service\SaveSections;
use Cosmos\Cms\Domain\Model\Page;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Cosmos\Cms\UI\Form\PageForm;
use Cosmos\Cms\UI\Section\SectionInput;
use Cosmos\Cms\UI\Section\SectionType;
use Cosmos\Cms\UI\Section\SectionTypes;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;
use Illuminate\Support\ViewErrorBag;

final class PageEditor extends Form
{
    public function __construct(
        FileResolver $files,
        TemplateEngine $engine,
        FormHandler $handler,
        private readonly PageRepository $pages,
        private readonly SectionRepository $sections,
        private readonly SectionTypes $types,
    ) {
        parent::__construct($files, $engine, $handler);
        $this->template = 'Cosmos_Cms::page/form';
    }

    public function getPage(): ?Page
    {
        $id = $this->getData('record_id');

        return $id === null ? null : $this->pages->find((int) $id);
    }

    /** The state of Page Builder; after a refused save it is what was sent. */
    public function getBuilderConfig(): string
    {
        $page = $this->getPage();
        $sections = $page === null ? [] : $this->sections->forPage((int) $page->id());
        $nodes = SectionInput::nodes($sections);
        if ($page !== null && trim($page->content()) !== '') {
            array_unshift($nodes, [
                'type' => 'html', 'name' => __('HTML Code'), 'anchor' => $this->freeAnchor($sections), 'active' => true,
                'column' => 0, 'data' => ['content' => $page->content()], 'children' => [],
            ]);
        }
        $sent = json_decode((string) old('sections'), true);
        $errors = session('errors');

        return (string) json_encode([
            'page' => $page?->id(),
            'nodes' => $nodes,
            'sent' => is_array($sent) ? $sent['nodes'] ?? null : null,
            'errors' => (object) ($errors instanceof ViewErrorBag ? array_filter($errors->getMessages(), fn (string $key) => str_contains($key, '.'), ARRAY_FILTER_USE_KEY) : []),
            'revision' => SaveSections::revision($sections),
            'types' => array_values(array_map($this->type(...), $this->types->all())),
            'token' => csrf_token(),
            'texts' => ScriptTexts::builder(),
            'urls' => [
                'preview' => route('admin.cms-builder.preview'), 'media' => route('admin.cms-builder.media'),
                'templates' => route('admin.cms-builder.templates'), 'upload' => route('admin.media.store'),
            ],
        ], JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @param list<Section> $sections */
    private function freeAnchor(array $sections): string
    {
        $used = array_map(fn (Section $section) => $section->anchor(), array_merge([], ...array_map(fn (Section $section) => $section->flatten(), $sections)));
        for ($n = 2, $anchor = 'html-code'; in_array($anchor, $used, true); $n++) {
            $anchor = "html-code-{$n}";
        }

        return $anchor;
    }

    /** @return array<string, mixed> */
    private function type(SectionType $type): array
    {
        return [
            'code' => $type->code(), 'label' => $type->label(), 'group' => $type->group(), 'icon' => $type->icon(),
            'slots' => $type->slots(), 'top' => $type->isTopLevel(), 'standalone' => $type->isStandalone(), 'listed' => $type->isListed(),
            'defaults' => (object) $type->defaults(),
            'fields' => array_map(fn (FormField $field) => [
                'name' => $field->name, 'label' => $field->label, 'type' => $field->type, 'comment' => $field->comment, 'required' => $field->isRequired(),
                'options' => array_map(fn (string|int $value, string $label) => [(string) $value, $label], array_keys($field->options), $field->options),
            ], $type->fields()),
        ];
    }

    /**
     * Fields added by other modules make a group of their own.
     *
     * @return array<string, array{label: string, open: bool, fields: list<FormField>}>
     */
    public function getGroups(): array
    {
        $form = $this->getForm();
        $fields = [];
        foreach ($this->getFields() as $field) {
            $fields[$field->name] = $field;
        }

        $groups = [];
        foreach ($form instanceof PageForm ? $form->groups() : [] as $code => $group) {
            $own = array_values(array_intersect_key($fields, array_flip($group['fields'])));
            $fields = array_diff_key($fields, array_flip($group['fields']));
            $groups[$code] = ['fields' => $own] + $group;
        }
        if ($fields !== []) {
            $groups['more'] = ['label' => __('Additional settings'), 'open' => true, 'fields' => array_values($fields)];
        }

        return $groups;
    }

    public function renderField(FormField $field, mixed $value): string
    {
        return $this->engine->render($this->files->template('Cosmos_Cms::page/field'), ['field' => $field, 'value' => $value]);
    }

    public function renderBuilder(): string
    {
        return $this->engine->render($this->files->template('Cosmos_Cms::page/builder'), ['block' => $this]);
    }

    public function siteUrl(string $path = ''): string
    {
        return rtrim((string) config('app.url'), '/').'/'.$path;
    }
}
