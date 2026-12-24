<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Http\Controllers;

use Cosmos\Cms\Domain\Model\Page;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\Infrastructure\Persistence\TemplateRecord;
use Cosmos\Cms\UI\Http\PageView;
use Cosmos\Cms\UI\Section\SectionInput;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\DesignContext;
use Cosmos\Media\Domain\Repository\MediaStorage;
use Cosmos\Media\Infrastructure\Persistence\EloquentMediaRepository;
use Cosmos\Media\Infrastructure\Persistence\MediaRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class BuilderController
{
    public function __construct(private PageRepository $pages, private SectionInput $input) {}

    /** The page as it will look, from the unsaved state of its form. */
    public function preview(Request $request, DesignContext $design): Response
    {
        $input = $request->validate([
            'page' => ['nullable', 'integer'], 'title' => ['nullable', 'string'], 'heading' => ['nullable', 'string'],
            'layout' => ['nullable', 'regex:/^[a-z0-9-]{0,32}$/'], 'nodes' => ['array'],
        ]);
        $page = isset($input['page']) ? $this->pages->find((int) $input['page']) ?? abort(404) : new Page(null, 'New page', 'new-page', '');
        $page = Page::fromSnapshot([
            'title' => $input['title'] ?? '', 'heading' => trim($input['heading'] ?? ''), 'layout' => $input['layout'] ?? '', 'content' => '',
        ] + $page->snapshot());
        $sections = array_values(array_filter($this->input->draft((array) $request->json('nodes')), fn (Section $section) => $section->isActive()));
        $design->setArea(Area::Frontend);

        return new Response(PageView::make($page, $sections)->with('cms_preview', true)->render());
    }

    public function media(EloquentMediaRepository $media, MediaStorage $storage): JsonResponse
    {
        return new JsonResponse(MediaRecord::query()->where('mime', 'like', 'image/%')->latest('id')->limit(200)->get()
            ->map(fn (MediaRecord $record) => [
                'id' => (string) $record->id, 'name' => $record->name, 'url' => $storage->url($media->toDomain($record), 320),
            ])->all());
    }

    public function templates(): JsonResponse
    {
        return new JsonResponse(TemplateRecord::query()->orderBy('name')->get()->map(fn (TemplateRecord $record) => [
            'id' => $record->id, 'name' => $record->name,
            // Elements of modules that are gone are left out.
            'nodes' => SectionInput::nodes($this->input->draft((array) $record->nodes)),
        ])->all());
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $name = $request->validate(['name' => ['required', 'string', 'max:191'], 'nodes' => ['required', 'array']])['name'];
        $record = TemplateRecord::query()->create(['name' => $name, 'nodes' => SectionInput::nodes($this->input->validate((array) $request->json('nodes')))]);

        return new JsonResponse(['id' => $record->id], 201);
    }

    public function destroyTemplate(int $template): JsonResponse
    {
        TemplateRecord::query()->findOrFail($template)->delete();

        return new JsonResponse(null, 204);
    }
}
