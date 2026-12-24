<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Form;

use Cosmos\Backend\UI\Form\FormDefinition;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Cms\Application\Service\SaveSection;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Cosmos\Cms\UI\Section\SectionType;
use LogicException;

final class SectionForm extends FormDefinition
{
    private ?SectionType $type = null;

    private int $pageId = 0;

    public function __construct(
        private readonly SectionRepository $sections,
        private readonly SaveSection $save,
    ) {}

    public function for(int $pageId, SectionType $type): self
    {
        $form = clone $this;
        $form->pageId = $pageId;
        $form->type = $type;

        return $form;
    }

    public function id(): string
    {
        return 'section-form';
    }

    public function title(): string
    {
        return $this->type()->label();
    }

    public function fields(?int $id): array
    {
        return [
            FormField::make('section_name', __('Name'))->rules(['required', 'string', 'max:191'])
                ->comment(__('Shown in the list of sections. A theme may use it in the menu.')),
            FormField::make('section_anchor', __('Anchor'))->rules(['required', 'string', 'max:64'])
                ->comment(__('The part of the address after "#". Unique on the page.')),
            ...$this->type()->fields(),
            FormField::make('section_active', __('Visible'))->type('toggle'),
        ];
    }

    public function load(?int $id): array
    {
        $section = $id === null ? null : $this->sections->find($id);

        return $section === null
            ? ['section_active' => true]
            : ['section_name' => $section->name(), 'section_anchor' => $section->anchor(), 'section_active' => $section->isActive()] + $section->data();
    }

    public function save(?int $id, array $data): int
    {
        $own = ['section_name' => 1, 'section_anchor' => 1, 'section_active' => 1];

        return (int) $this->save->handle(
            $id, $this->pageId, $this->type()->code(), (string) $data['section_name'], (string) $data['section_anchor'],
            array_diff_key($data, $own), (bool) $data['section_active'],
        )->id();
    }

    private function type(): SectionType
    {
        return $this->type ?? throw new LogicException('Call SectionForm::for() first.');
    }
}
