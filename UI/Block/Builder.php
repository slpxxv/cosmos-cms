<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Block;

use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Cms\Application\Service\SaveSections;
use Cosmos\Cms\Domain\Model\Page;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Cosmos\Cms\UI\Section\SectionType;
use Cosmos\Cms\UI\Section\SectionTypes;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

final class Builder extends Template
{
    public function __construct(
        FileResolver $files,
        TemplateEngine $engine,
        private readonly SectionRepository $sections,
        private readonly SectionTypes $types,
    ) {
        parent::__construct($files, $engine);
        $this->template = 'Cosmos_Cms::builder';
    }

    public function getPage(): Page
    {
        return $this->pageData('page');
    }

    public function getConfig(): string
    {
        $id = (int) $this->getPage()->id();
        $sections = $this->sections->forPage($id);

        return (string) json_encode([
            'nodes' => array_map($this->node(...), $sections),
            'revision' => SaveSections::revision($sections),
            'types' => array_values(array_map($this->type(...), $this->types->all())),
            'token' => csrf_token(),
            'urls' => [
                'save' => route('admin.cms-builder.update', $id),
                'preview' => route('admin.cms-builder.preview', $id),
                'media' => route('admin.cms-builder.media', $id),
                'upload' => route('admin.media.store'),
            ],
        ], JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return array<string, mixed> */
    private function node(Section $section): array
    {
        return [
            'type' => $section->type(), 'name' => $section->name(), 'anchor' => $section->anchor(), 'active' => $section->isActive(),
            'column' => $section->column(), 'data' => (object) $section->data(), 'children' => array_map($this->node(...), $section->children()),
        ];
    }

    /** @return array<string, mixed> */
    private function type(SectionType $type): array
    {
        return [
            'code' => $type->code(), 'label' => $type->label(), 'group' => $type->group(), 'container' => $type->isContainer(),
            'standalone' => $type->isStandalone(), 'defaults' => (object) $type->defaults(),
            'fields' => array_map(fn (FormField $field) => [
                'name' => $field->name, 'label' => $field->label, 'type' => $field->type, 'comment' => $field->comment, 'required' => $field->isRequired(),
                'options' => array_map(fn (string|int $value, string $label) => [(string) $value, $label], array_keys($field->options), $field->options),
            ], $type->fields()),
        ];
    }
}
