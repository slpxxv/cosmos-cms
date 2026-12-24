<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Form\FormHandler;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Cms\Application\Service\ArrangeSections;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Cosmos\Cms\UI\Form\SectionForm;
use Cosmos\Cms\UI\Section\SectionType;
use Cosmos\Cms\UI\Section\SectionTypes;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class SectionsController
{
    public function __construct(
        private Messages $messages,
        private PageRepository $pages,
        private SectionRepository $sections,
        private SectionTypes $types,
        private SectionForm $form,
        private FormHandler $forms,
    ) {}

    public function create(Request $request, int $page): Page
    {
        abort_if($this->pages->find($page) === null, 404);

        return $this->page($page, $this->type((string) $request->query('type')), null);
    }

    public function store(Request $request, int $page): RedirectResponse
    {
        abort_if($this->pages->find($page) === null, 404);

        return $this->submit($request, $page, $this->type((string) $request->query('type')), null);
    }

    public function edit(int $page, int $section): Page
    {
        $current = $this->section($page, $section);

        return $this->page($page, $this->type($current->type()), $current);
    }

    public function update(Request $request, int $page, int $section): RedirectResponse
    {
        return $this->submit($request, $page, $this->type($this->section($page, $section)->type()), $section);
    }

    public function destroy(int $page, int $section): RedirectResponse
    {
        $this->section($page, $section);
        $this->sections->delete($section);
        $this->messages->success(__('Section was deleted.'));

        return $this->backToList($page);
    }

    public function move(ArrangeSections $arrange, int $page, int $section, string $direction): RedirectResponse
    {
        $this->section($page, $section);
        $arrange->move($section, $direction === 'up' ? -1 : 1);

        return $this->backToList($page);
    }

    public function toggle(ArrangeSections $arrange, int $page, int $section): RedirectResponse
    {
        $this->section($page, $section);
        $this->messages->success($arrange->toggle($section)->isActive() ? __('Section is visible.') : __('Section is hidden.'));

        return $this->backToList($page);
    }

    private function page(int $page, SectionType $type, ?Section $section): Page
    {
        return AdminPage::make('admin_cms_sections_edit', $section === null ? __('New section') : $section->name(), 'Cosmos_Cms::pages')
            ->tap(function (Layout $layout) use ($page, $type, $section): void {
                $layout->getBlock('cms.back')?->setData('url', route('admin.cms-pages.edit', $page).'#sections');
                $layout->getBlock('cms.form')?->setData([
                    'form' => $this->form->for($page, $type),
                    'record_id' => $section?->id(),
                    'action' => $section === null
                        ? route('admin.cms-sections.store', ['page' => $page, 'type' => $type->code()])
                        : route('admin.cms-sections.update', [$page, $section->id()]),
                    'method' => $section === null ? 'POST' : 'PUT',
                ]);
                $section === null
                    ? $layout->structure()->remove('cms.delete')
                    : $layout->getBlock('cms.delete')?->setData('url', route('admin.cms-sections.destroy', [$page, $section->id()]));
            });
    }

    private function submit(Request $request, int $page, SectionType $type, ?int $id): RedirectResponse
    {
        try {
            $saved = $this->forms->submit($this->form->for($page, $type), $id, $request->all());
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back()->withInput();
        }
        $this->messages->success(__('Section was saved.'));

        return redirect()->route('admin.cms-sections.edit', [$page, $saved]);
    }

    private function section(int $page, int $id): Section
    {
        $section = $this->sections->find($id);
        abort_unless($section?->pageId() === $page, 404);

        return $section;
    }

    private function type(string $code): SectionType
    {
        return $this->types->find($code) ?? abort(404);
    }

    private function backToList(int $page): RedirectResponse
    {
        return redirect()->to(route('admin.cms-pages.edit', $page).'#sections');
    }
}
