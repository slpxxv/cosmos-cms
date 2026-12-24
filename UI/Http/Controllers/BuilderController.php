<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Http\Controllers;

use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Cms\Application\Service\SaveSections;
use Cosmos\Cms\Domain\Exception\PageChanged;
use Cosmos\Cms\Domain\Model\Page;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\UI\Http\PageView;
use Cosmos\Cms\UI\Section\SectionInput;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\DesignContext;
use Cosmos\Framework\View\Result\Page as Result;
use Cosmos\Media\Domain\Repository\MediaStorage;
use Cosmos\Media\Infrastructure\Persistence\EloquentMediaRepository;
use Cosmos\Media\Infrastructure\Persistence\MediaRecord;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class BuilderController
{
    public function __construct(private PageRepository $pages, private SectionInput $input) {}

    public function edit(int $page): Result
    {
        $current = $this->page($page);

        return AdminPage::make('admin_cms_builder', $current->title(), 'Cosmos_Cms::pages')->with('page', $current);
    }

    public function update(Request $request, SaveSections $save, int $page): JsonResponse
    {
        $this->page($page);
        $sections = $this->input->validate((array) $request->json('nodes'));

        try {
            return new JsonResponse(['revision' => $save->handle($page, $sections, (string) $request->json('revision'))]);
        } catch (PageChanged $e) {
            return new JsonResponse(['message' => $e->getMessage()], 409);
        } catch (DomainException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 422);
        }
    }

    public function preview(Request $request, DesignContext $design, int $page): Response
    {
        $current = $this->page($page);
        $sections = array_values(array_filter(
            $this->input->draft((array) $request->json('nodes')),
            fn (Section $section) => $section->isActive(),
        ));
        $design->setArea(Area::Frontend);

        return new Response(PageView::make($current, $sections)->with('cms_preview', true)->render());
    }

    public function media(EloquentMediaRepository $media, MediaStorage $storage, int $page): JsonResponse
    {
        $this->page($page);

        return new JsonResponse(MediaRecord::query()->where('mime', 'like', 'image/%')->latest('id')->limit(200)->get()
            ->map(fn (MediaRecord $record) => [
                'id' => (string) $record->id, 'name' => $record->name, 'url' => $storage->url($media->toDomain($record), 320),
            ])->all());
    }

    private function page(int $id): Page
    {
        return $this->pages->find($id) ?? abort(404);
    }
}
