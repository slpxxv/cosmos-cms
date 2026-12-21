<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Form\FormHandler;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Cms\Domain\Repository\BlockRepository;
use Cosmos\Cms\UI\Form\BlockForm;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class BlocksController
{
    private const string MENU = 'Cosmos_Cms::blocks';

    public function __construct(private Messages $messages, private BlockRepository $records) {}

    public function index(): Page
    {
        return AdminPage::make('admin_cms_blocks_index', __('Blocks'), self::MENU);
    }

    public function create(): Page
    {
        return $this->page(null);
    }

    public function edit(int $block): Page
    {
        abort_if($this->records->find($block) === null, 404);

        return $this->page($block);
    }

    public function store(Request $request, FormHandler $forms, BlockForm $form): RedirectResponse
    {
        return $this->save($request, $forms, $form, null);
    }

    public function update(Request $request, FormHandler $forms, BlockForm $form, int $block): RedirectResponse
    {
        return $this->save($request, $forms, $form, $block);
    }

    public function destroy(int $block): RedirectResponse
    {
        $this->records->delete($block);
        $this->messages->success(__('Block was deleted.'));

        return redirect()->route('admin.cms-blocks.index');
    }

    private function page(?int $id): Page
    {
        return AdminPage::make('admin_cms_blocks_edit', $id === null ? __('New block') : __('Edit block'), self::MENU)
            ->tap(function (Layout $layout) use ($id): void {
                $layout->getBlock('cms.form')?->setData([
                    'record_id' => $id,
                    'action' => $id === null ? route('admin.cms-blocks.store') : route('admin.cms-blocks.update', $id),
                    'method' => $id === null ? 'POST' : 'PUT',
                ]);
                $id === null
                    ? $layout->structure()->remove('cms.delete')
                    : $layout->getBlock('cms.delete')?->setData('url', route('admin.cms-blocks.destroy', $id));
            });
    }

    private function save(Request $request, FormHandler $forms, BlockForm $form, ?int $id): RedirectResponse
    {
        try {
            $saved = $forms->submit($form, $id, $request->all());
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back()->withInput();
        }
        $this->messages->success(__('Block was saved.'));

        return redirect()->route('admin.cms-blocks.edit', $saved);
    }
}
