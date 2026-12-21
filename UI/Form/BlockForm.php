<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Form;

use Cosmos\Backend\UI\Form\FormDefinition;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Cms\Application\Service\SaveBlock;
use Cosmos\Cms\Domain\Repository\BlockRepository;

final class BlockForm extends FormDefinition
{
    public function __construct(
        private readonly BlockRepository $blocks,
        private readonly SaveBlock $save,
    ) {}

    public function id(): string
    {
        return 'block-form';
    }

    public function title(): string
    {
        return __('Block');
    }

    public function fields(?int $id): array
    {
        return [
            FormField::make('title', __('Title'))->rules(['required', 'string', 'max:191']),
            FormField::make('code', __('Code'))->rules(['required', 'string', 'max:64'])
                ->comment(__('Used in {{block code}} and in layouts.')),
            FormField::make('content', __('Content'))->type('textarea')->rules(['nullable', 'string'])->comment(__('HTML.')),
            FormField::make('is_active', __('Published'))->type('toggle'),
        ];
    }

    public function load(?int $id): array
    {
        return ($id === null ? null : $this->blocks->find($id)?->snapshot()) ?? ['is_active' => true];
    }

    public function save(?int $id, array $data): int
    {
        return (int) $this->save->handle($id, $data)->id();
    }
}
