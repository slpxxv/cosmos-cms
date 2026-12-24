<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Form;

use Cosmos\Backend\UI\Form\FormDefinition;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Cms\Application\Service\SavePage;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Illuminate\Support\Str;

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
            FormField::make('is_active', __('Enable Page'))->type('toggle')->comment(__('A disabled page answers "not found".')),
            FormField::make('title', __('Page Title'))->rules(['required', 'string', 'max:191']),
            FormField::make('heading', __('Content Heading'))->rules(['nullable', 'string', 'max:255'])
                ->comment(__('Shown above the content. Empty: no heading.')),
            FormField::make('identifier', __('URL key'))->rules([$id === null ? 'nullable' : 'required', 'string', 'max:191'])->readonly($home)
                ->comment(match (true) {
                    $home => __('The home page is shown at "/".'),
                    $id === null => __('E.g. about-us. Empty: made from the title.'),
                    default => __('E.g. about-us. A changed address redirects to the new one.'),
                }),
            FormField::make('meta_title', __('Meta title'))->rules(['nullable', 'string', 'max:191'])
                ->comment(__('Empty: the page title. Search engines show about 60 characters.')),
            FormField::make('meta_description', __('Meta description'))->type('textarea')->rules(['nullable', 'string', 'max:500'])
                ->comment(__('Search engines show about 155 characters.')),
            FormField::make('is_indexed', __('Show in search results'))->type('toggle')
                ->comment(__('Off: the page asks search engines not to list it and leaves the sitemap.')),
            FormField::make('layout', __('Layout'))->type('select', [
                '1column' => __('Header, content and footer'), 'empty' => __('Content only, without the header and footer'),
            ])->comment(__('Empty: the theme decides.')),
        ];
    }

    /** @return array<string, array{label: string, open: bool, fields: list<string>}> */
    public function groups(): array
    {
        return [
            'general' => ['label' => '', 'open' => true, 'fields' => ['is_active', 'title']],
            'content' => ['label' => __('Content'), 'open' => true, 'fields' => ['heading']],
            'seo' => ['label' => __('Search Engine Optimization'), 'open' => false, 'fields' => ['identifier', 'meta_title', 'meta_description', 'is_indexed']],
            'design' => ['label' => __('Design'), 'open' => false, 'fields' => ['layout']],
        ];
    }

    public function load(?int $id): array
    {
        return ($id === null ? null : $this->pages->find($id)?->snapshot()) ?? ['is_active' => true, 'is_indexed' => true];
    }

    public function save(?int $id, array $data): int
    {
        $data['content'] = $id === null ? '' : $this->pages->find($id)?->content();
        if (trim((string) ($data['identifier'] ?? '')) === '') {
            $data['identifier'] = Str::slug((string) $data['title']);
        }

        return (int) $this->save->handle($id, $data)->id();
    }
}
