<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Block;

use Cosmos\Backend\UI\Block\Widget\Form;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Backend\UI\Form\FormHandler;
use Cosmos\Cms\Domain\Model\Page;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Cosmos\Cms\UI\Form\PageForm;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

final class PageEditor extends Form
{
    public function __construct(
        FileResolver $files,
        TemplateEngine $engine,
        FormHandler $handler,
        private readonly PageRepository $pages,
        private readonly SectionRepository $sections,
    ) {
        parent::__construct($files, $engine, $handler);
        $this->template = 'Cosmos_Cms::page/form';
    }

    public function getPage(): ?Page
    {
        $id = $this->getData('record_id');

        return $id === null ? null : $this->pages->find((int) $id);
    }

    /** @return list<Section> */
    public function getSections(): array
    {
        $id = $this->getData('record_id');

        return $id === null ? [] : $this->sections->forPage((int) $id);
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

    public function siteUrl(string $path = ''): string
    {
        return rtrim((string) config('app.url'), '/').'/'.$path;
    }
}
