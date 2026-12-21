<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Form;

use Cosmos\Backend\UI\Form\FormDefinition;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Cms\Application\Service\SavePage;
use Cosmos\Cms\Domain\Repository\PageRepository;

final class PageForm extends FormDefinition
{
    public function __construct(
        private readonly PageRepository $pages,
        private readonly SavePage $save,
    ) {}

    public function id(): string
    {
        return 'page-form';
    }

    public function title(): string
    {
        return __('Page');
    }

    public function fields(?int $id): array
    {
        $home = $id !== null && $this->pages->find($id)?->isHome();

        return [
            FormField::make('title', __('Title'))->rules(['required', 'string', 'max:191']),
            FormField::make('identifier', __('Address'))->rules(['required', 'string', 'max:191'])->readonly($home)
                ->comment($home ? __('The home page is shown at "/".') : __('E.g. about-us. A changed address redirects to the new one.')),
            FormField::make('content', __('Content'))->type('textarea')->rules(['nullable', 'string'])
                ->comment(__('HTML. Insert a block with {{block code}}.')),
            FormField::make('meta_title', __('Meta title'))->rules(['nullable', 'string', 'max:191']),
            FormField::make('meta_description', __('Meta description'))->rules(['nullable', 'string', 'max:500']),
            FormField::make('is_active', __('Published'))->type('toggle'),
        ];
    }

    public function load(?int $id): array
    {
        return ($id === null ? null : $this->pages->find($id)?->snapshot()) ?? ['is_active' => true];
    }

    public function save(?int $id, array $data): int
    {
        return (int) $this->save->handle($id, $data)->id();
    }
}
