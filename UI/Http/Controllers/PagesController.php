<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Form\FormHandler;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Cms\Application\Service\DeletePage;
use Cosmos\Cms\Application\Service\DuplicatePage;
use Cosmos\Cms\Application\Service\SavePage;
use Cosmos\Cms\Application\Service\SaveSections;
use Cosmos\Cms\Domain\Exception\PageChanged;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\UI\Form\PageForm;
use Cosmos\Cms\UI\Section\SectionInput;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use DomainException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class PagesController
{
    private const string MENU = 'Cosmos_Cms::pages';

    public function __construct(
        private Messages $messages,
        private PageRepository $records,
        private SectionInput $input,
        private SavePage $savePage,
        private SaveSections $saveSections,
        private DuplicatePage $duplicate,
        private ConnectionInterface $db,
    ) {}

    public function index(): Page
    {
        return AdminPage::make('admin_cms_pages_index', __('Pages'), self::MENU);
    }

    public function create(): Page
    {
        return $this->page(null);
    }

    public function edit(int $page): Page
    {
        abort_if($this->records->find($page) === null, 404);

        return $this->page($page);
    }

    public function store(Request $request, FormHandler $forms, PageForm $form): RedirectResponse
    {
        return $this->save($request, $forms, $form, null);
    }

    public function update(Request $request, FormHandler $forms, PageForm $form, int $page): RedirectResponse
    {
        return $this->save($request, $forms, $form, $page);
    }

    public function destroy(DeletePage $delete, int $page): RedirectResponse
    {
        try {
            $delete->handle($page);
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back();
        }
        $this->messages->success(__('Page was deleted.'));

        return redirect()->route('admin.cms-pages.index');
    }

    private function page(?int $id): Page
    {
        return AdminPage::make('admin_cms_pages_edit', $id === null ? __('New page') : (string) $this->records->find($id)?->title(), self::MENU)
            ->tap(function (Layout $layout) use ($id): void {
                $layout->getBlock('cms.form')?->setData([
                    'record_id' => $id,
                    'action' => $id === null ? route('admin.cms-pages.store') : route('admin.cms-pages.update', $id),
                    'method' => $id === null ? 'POST' : 'PUT',
                ]);
                if ($id === null) {
                    foreach (['cms.delete', 'cms.view'] as $name) {
                        $layout->structure()->remove($name);
                    }

                    return;
                }
                $page = $this->records->find($id);
                $page?->isActive()
                    ? $layout->getBlock('cms.view')?->setData('url', url($page->isHome() ? '/' : $page->identifier()))
                    : $layout->structure()->remove('cms.view');
                $page?->isHome()
                    ? $layout->structure()->remove('cms.delete')
                    : $layout->getBlock('cms.delete')?->setData('url', route('admin.cms-pages.destroy', $id));
            });
    }

    private function save(Request $request, FormHandler $forms, PageForm $form, ?int $id): RedirectResponse
    {
        // Empty when Page Builder was not used.
        $builder = json_decode($request->string('sections')->value(), true);

        try {
            $sections = is_array($builder) ? $this->input->validate((array) ($builder['nodes'] ?? [])) : null;
            $saved = $this->db->transaction(function () use ($request, $forms, $form, $id, $sections, $builder): int {
                $saved = $forms->submit($form, $id, $request->all());
                if ($sections !== null) {
                    $this->saveSections->handle($saved, $sections, $id === null ? null : (string) ($builder['revision'] ?? ''));
                    // The builder has taken the hand-written HTML over as an element.
                    $page = $this->records->find($saved);
                    if ($page !== null && $page->content() !== '') {
                        $this->savePage->handle($saved, ['content' => ''] + $page->snapshot());
                    }
                }

                return $saved;
            });
            $copy = $request->input('after') === 'duplicate' ? $this->duplicate->handle($saved) : null;
        } catch (PageChanged) {
            $this->messages->error(__('Not saved: this page was changed in another window. Your version is below. Save again to replace the other one.'));

            return back()->withInput();
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back()->withInput();
        }
        $this->messages->success($copy === null ? __('Page was saved.') : __('Page was saved. This is its copy, not published yet.'));

        return $request->input('after') === 'close'
            ? redirect()->route('admin.cms-pages.index')
            : redirect()->route('admin.cms-pages.edit', $copy?->id() ?? $saved);
    }
}
