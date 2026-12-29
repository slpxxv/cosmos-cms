<?php

declare(strict_types=1);

namespace Cosmos\Cms\Tests;

use Cosmos\Cms\Application\Service\SaveBlock;
use Cosmos\Cms\Application\Service\SavePage;
use Cosmos\Cms\Application\Service\SaveSections;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Cms\Domain\Repository\BlockRepository;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Cosmos\Cms\Infrastructure\Persistence\PageRecord;
use Cosmos\Cms\Infrastructure\Persistence\SectionRecord;
use Cosmos\Cms\UI\Section\VideoSection;
use Cosmos\Framework\Testing\TestCase;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\DesignContext;
use Cosmos\Media\Application\Service\UploadMedia;
use Cosmos\Media\Infrastructure\Persistence\EloquentMediaRepository;
use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

final class CmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_exists_after_installation(): void
    {
        $this->get('/')->assertOk()->assertSee('<h1>Welcome</h1>', false);
    }

    public function test_page_with_a_block_is_cached_until_either_changes(): void
    {
        $blocks = $this->app->make(SaveBlock::class);
        $block = $blocks->handle(null, ['code' => 'contact', 'title' => 'Contact', 'content' => '<b>old phone</b>']);
        $page = $this->app->make(SavePage::class)->handle(null, [
            'title' => 'About', 'identifier' => 'about', 'content' => '<p>Us</p>{{block contact}}{{ block missing }}', 'meta_description' => 'Who we are',
        ]);

        $this->get('/about')->assertOk()->assertHeader('X-Cosmos-Cache', 'MISS')
            ->assertSee('<p>Us</p><b>old phone</b>', false)->assertSee('Who we are')->assertDontSee('{{', false);
        $this->get('/about')->assertHeader('X-Cosmos-Cache', 'HIT');

        $blocks->handle($block->id(), ['code' => 'contact', 'title' => 'Contact', 'content' => 'new phone']);
        $this->get('/about')->assertHeader('X-Cosmos-Cache', 'MISS')->assertSee('new phone');

        $this->app->make(SavePage::class)->handle($page->id(), ['title' => 'About', 'identifier' => 'about-us', 'content' => 'Moved']);
        $this->get('/about')->assertStatus(301)->assertRedirect('/about-us');
        $this->get('/about-us')->assertSee('Moved');
    }

    public function test_hidden_pages_are_not_served_or_listed(): void
    {
        $pages = $this->app->make(SavePage::class);
        $page = $pages->handle(null, ['title' => 'Draft', 'identifier' => 'draft', 'content' => 'x']);
        $this->get('/sitemap.xml')->assertSee('/draft</loc>', false);

        $pages->handle($page->id(), ['title' => 'Draft', 'identifier' => 'draft', 'content' => 'x', 'is_active' => false]);

        $this->get('/draft')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('draft');
    }

    public function test_the_page_form_saves_what_the_builder_made(): void
    {
        $this->get('/')->assertHeader('X-Cosmos-Cache', 'MISS');
        $this->postJson('/admin/cms-builder/preview', [])->assertUnauthorized();
        $this->signIn();
        // The hand-written HTML of the page opens as an element.
        $this->get('/admin/cms-pages/1/edit')->assertOk()->assertSee('"type":"html"', false)->assertSee('html-code', false);
        $this->getJson('/admin/cms-builder/media')->assertOk()->assertExactJson([]);

        $empty = SaveSections::revision([]);
        $nodes = [
            $this->node('heading', 'first', ['text' => 'First <b>', 'level' => 'h2', 'unknown' => 'x']),
            $this->node('row', 'band', ['padding' => 'none', 'height' => 'auto', 'vertical' => 'top', 'background' => '#112233'], [
                $this->node('columns', 'halves', ['layout' => '1-1', 'gap' => 'small'], [
                    ['column' => 1] + $this->node('text', 'right', ['content' => '<i>Right</i>']),
                    ['column' => 0] + $this->node('buttons', 'links', ['align' => 'left'], [$this->node('button', 'left', ['label' => 'Left', 'link' => '/left'])]),
                    ['active' => false] + $this->node('text', 'secret', ['content' => 'Hidden text']),
                ]),
            ]),
            $this->node('tabs', 'facts', ['titles' => "One\nTwo", 'align' => 'left'], [['column' => 1] + $this->node('map', 'place', ['latitude' => '52.2', 'longitude' => '21', 'zoom' => '14', 'height' => 'small'])]),
            $this->node('slider', 'slides', [], [$this->node('banner', 'offer', ['heading' => 'Offer', 'height' => 'small', 'align' => 'left'])]),
        ];

        $this->postJson('/admin/cms-builder/preview', ['page' => 1, 'heading' => 'Unsaved heading', 'nodes' => $nodes])->assertOk()
            ->assertSee('data-cms-id="first"', false)->assertSee('data-cms-column="1"', false)->assertSee('data-cms-edit="text"', false)
            ->assertSee('Unsaved heading')->assertDontSee('Hidden text');
        $this->postJson('/admin/cms-builder/preview', ['nodes' => $nodes])->assertOk();
        $this->assertDatabaseCount('cms_sections', 0);

        // Without the builder the content stays as it was.
        $this->savePage(null)->assertRedirect('/admin/cms-pages/1/edit');
        $this->assertDatabaseHas('cms_pages', ['identifier' => 'home', 'content' => '<h1>Welcome</h1><p>Edit this page in the administration.</p>']);

        $this->savePage(['revision' => $empty, 'nodes' => $nodes])->assertSessionHasNoErrors()->assertRedirect('/admin/cms-pages/1/edit');
        $this->assertDatabaseCount('cms_sections', 11);
        $this->assertDatabaseHas('cms_pages', ['identifier' => 'home', 'content' => '', 'heading' => 'Hello']);
        $this->assertStringNotContainsString('unknown', (string) SectionRecord::query()->where('anchor', 'first')->value('data->unknown'));

        // Someone else saved in the meantime: refused once, then the sender may replace it.
        $this->savePage(['revision' => $empty, 'nodes' => []])->assertSessionHasInput('sections');
        $this->assertDatabaseCount('cms_sections', 11);

        $this->storefront()->assertSeeInOrder(['<h1 class="cms-title">Hello</h1>', 'id="first"', 'First &lt;b&gt;</h2>', 'background:#112233', 'href="/left"', '<i>Right</i>', '>Two</button>', 'marker=52.2', 'Offer'], false)
            ->assertDontSee('Hidden text')->assertDontSee('data-cms-column', false)->assertDontSee('data-cms-edit', false);
        $this->app->make('auth')->guard('admin')->logout();
        $this->storefront()->assertHeader('X-Cosmos-Cache', 'MISS');
        $this->storefront()->assertHeader('X-Cosmos-Cache', 'HIT');
        $this->app->make(SaveSections::class)->handle(1, []);
        $this->storefront()->assertHeader('X-Cosmos-Cache', 'MISS')->assertDontSee('id="first"', false);
    }

    public function test_the_builder_refuses_wrong_elements(): void
    {
        $this->signIn();
        $save = fn (array ...$nodes) => $this->savePage(['revision' => SaveSections::revision([]), 'nodes' => $nodes]);
        $row = ['padding' => 'none', 'height' => 'auto', 'vertical' => 'top'];
        $columns = ['layout' => '1-1', 'gap' => 'none'];

        $save($this->node('button', 'a', ['label' => 'A', 'link' => 'javascript:alert(1)']))->assertSessionHasErrors('a.link')->assertSessionHasInput('sections');
        $this->get('/admin/cms-pages/1/edit')->assertSee('"a.link":', false)->assertSee('"sent":[{"uid":"a"', false);
        $save($this->node('button', 'a', ['label' => 'A', 'link' => '//example.com']))->assertSessionHasErrors('a.link');
        $save($this->node('button', 'a', ['label' => 'A', 'link' => '#']), $this->node('missing', 'b', []))->assertSessionDoesntHaveErrors('a.link');
        $save($this->node('heading', 'a', ['text' => '', 'level' => 'h1']))->assertSessionHasErrors(['a.text', 'a.level']);
        $save($this->node('image', 'a', ['media_id' => '7']))->assertSessionHasErrors('a.media_id');
        $save($this->node('row', 'a', ['background' => 'red;x:y'] + $row))->assertSessionHasErrors('a.background');
        $save($this->node('row', 'a', $row, [$this->node('row', 'b', $row)]))->assertSessionHasErrors('b.type');
        $save($this->node('columns', 'a', $columns, [$this->node('tabs', 'b', ['titles' => 'T', 'align' => 'left'], [$this->node('columns', 'c', $columns)])]))->assertSessionHasErrors('c.type');
        $save($this->node('buttons', 'a', ['align' => 'left'], [$this->node('text', 'b', [])]))->assertSessionHasErrors('b.type');
        $save($this->node('missing', 'a', []))->assertSessionHasErrors('a.type');
        $save($this->node('divider', 'a', []), $this->node('row', 'b', $row, [$this->node('divider', 'a', [])]))->assertSessionHasInput('sections');
        $save($this->node('divider', 'No spaces', []))->assertSessionHasInput('sections');
        $this->assertDatabaseCount('cms_sections', 0);
        $this->assertDatabaseMissing('cms_pages', ['heading' => 'Hello']);
    }

    public function test_elements_are_validated_with_a_fixed_number_of_queries(): void
    {
        Storage::fake('public');
        $this->signIn();
        $file = UploadedFile::fake()->image('p.jpg', 40, 30);
        $id = (string) $this->app->make(UploadMedia::class)->handle($file->getRealPath(), 'p.jpg')->id;
        $this->app->make(SaveBlock::class)->handle(null, ['code' => 'b1', 'title' => 'B1', 'content' => 'x']);
        $nodes = [];
        foreach (range(1, 5) as $i) {
            $nodes[] = $this->node('image', "image-{$i}", ['media_id' => $id, 'width' => '100', 'align' => 'left']);
            $nodes[] = $this->node('block', "block-{$i}", ['code' => 'b1']);
            $nodes[] = $this->node('row', "row-{$i}", ['padding' => 'none', 'height' => 'auto', 'vertical' => 'top'], [
                $this->node('columns', "columns-{$i}", ['layout' => '1-1', 'gap' => 'none'], [
                    ['column' => 1] + $this->node('text', "text-{$i}", ['content' => "Text {$i}"]),
                ]),
            ]);
        }
        DB::enableQueryLog();

        $this->savePage(['revision' => SaveSections::revision([]), 'nodes' => $nodes])->assertSessionHasNoErrors();

        $queries = array_column(DB::getQueryLog(), 'query');
        $this->assertCount(1, preg_grep('/from "media"/', $queries));
        // The builder's list of blocks, read once.
        $this->assertCount(1, preg_grep('/from "cms_blocks"/', $queries));

        // One insert for each depth of nesting.
        $this->assertCount(3, preg_grep('/^insert into "cms_sections"/', $queries));
        $saved = $this->app->make(SectionRepository::class)->forPage(1);
        $this->assertCount(15, $saved);
        $this->assertSame('text-5', $saved[14]->children()[0]->children()[0]->anchor());
        $this->assertSame(1, $saved[14]->children()[0]->children()[0]->column());
        $this->assertNotNull(SectionRecord::query()->first()->created_at);
    }

    public function test_a_page_can_be_copied_and_kept_as_a_template(): void
    {
        $this->signIn();
        $nodes = [$this->node('heading', 'first', ['text' => 'First', 'level' => 'h2'])];
        $this->savePage(['revision' => SaveSections::revision([]), 'nodes' => $nodes], 'duplicate');
        $this->assertDatabaseHas('cms_pages', ['identifier' => 'home-copy', 'is_active' => false, 'heading' => 'Hello']);
        $this->assertDatabaseCount('cms_sections', 2);
        $this->savePage(null, 'close')->assertRedirect('/admin/cms-pages');

        $url = '/admin/cms-builder/templates';
        $this->postJson($url, ['name' => '', 'nodes' => $nodes])->assertJsonValidationErrorFor('name');
        $this->postJson($url, ['name' => 'Bad', 'nodes' => [$this->node('heading', 'a', [])]])->assertJsonValidationErrorFor('a.text');
        $id = $this->postJson($url, ['name' => 'Start', 'nodes' => $nodes])->assertCreated()->json('id');
        $this->getJson($url)->assertJsonCount(1)->assertJsonPath('0.name', 'Start')->assertJsonPath('0.nodes.0.data.text', 'First');
        $this->deleteJson("{$url}/{$id}")->assertNoContent();
        $this->getJson($url)->assertExactJson([]);
    }

    public function test_a_page_can_stay_out_of_search_results_and_change_its_layout(): void
    {
        $pages = $this->app->make(SavePage::class);
        $page = $pages->handle(null, ['title' => 'Landing', 'identifier' => 'landing', 'content' => 'x']);
        $this->get('/landing')->assertSee('page-header', false)->assertDontSee('noindex');
        $this->get('/sitemap.xml')->assertSee('/landing</loc>', false);

        $pages->handle($page->id(), ['title' => 'Landing', 'identifier' => 'landing', 'content' => 'x', 'is_indexed' => false, 'layout' => 'empty']);
        $this->get('/landing')->assertOk()->assertSee('content="noindex, follow"', false)->assertDontSee('page-header', false);
        $this->get('/sitemap.xml')->assertDontSee('landing');
    }

    public function test_images_and_blocks_of_a_page_are_read_together(): void
    {
        Storage::fake('public');
        $blocks = $this->app->make(SaveBlock::class);
        $upload = $this->app->make(UploadMedia::class);
        $sections = [];
        foreach (range(1, 3) as $i) {
            $blocks->handle(null, ['code' => "b{$i}", 'title' => "B{$i}", 'content' => "block {$i}"]);
            $file = UploadedFile::fake()->image("p{$i}.jpg", 400, 300);
            $media = $upload->handle($file->getRealPath(), "p{$i}.jpg", "alt {$i}");
            $sections[] = new Section('image', "image {$i}", "image-{$i}", ['media_id' => (string) $media->id, 'width' => '100']);
            $sections[] = new Section('block', "block {$i}", "block-{$i}", ['code' => "b{$i}"]);
        }
        $sections[] = new Section('text', 'text', 'text', ['content' => '{{block b1}} {{ block gone }}']);
        $this->app->make(SaveSections::class)->handle(1, $sections);
        DB::enableQueryLog();

        $this->get('/')->assertOk()->assertSee('alt 1')->assertSee('alt 3')->assertSee('block 3');

        $queries = array_column(DB::getQueryLog(), 'query');
        // Framework 0.1.1 and older can only read media one by one.
        $this->assertCount(method_exists(EloquentMediaRepository::class, 'findMany') ? 1 : 3, preg_grep('/from "media"/', $queries));
        $this->assertCount(1, preg_grep('/from "cms_blocks"/', $queries));

        $this->app->make(SaveBlock::class)->handle($this->app->make(BlockRepository::class)->findByCode('b2')->id(), ['code' => 'b2', 'title' => 'B2', 'content' => 'changed']);
        $this->app->forgetScopedInstances();
        $this->get('/')->assertHeader('X-Cosmos-Cache', 'MISS')->assertSee('changed');
    }

    public function test_video_addresses(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', VideoSection::source('https://www.youtube.com/watch?t=1&v=dQw4w9WgXcQ')['src']);
        $this->assertSame('https://player.vimeo.com/video/123?dnt=1', VideoSection::source('https://vimeo.com/123')['src']);
        $this->assertSame('file', VideoSection::source('https://example.com/a.mp4')['kind']);
        $this->assertNull(VideoSection::source('https://example.com/page'));
    }

    private function signIn(): void
    {
        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');
    }

    /** @param array<string, mixed>|null $builder */
    private function savePage(?array $builder, string $after = ''): TestResponse
    {
        return $this->from('/admin/cms-pages/1/edit')->put('/admin/cms-pages/1', [
            'title' => 'Home', 'heading' => 'Hello', 'is_active' => 1, 'is_indexed' => 1, 'after' => $after,
            'sections' => $builder === null ? '' : json_encode($builder),
        ]);
    }

    private function storefront(): TestResponse
    {
        // The area is chosen once per process; the previous request was in the administration.
        $design = $this->app->make(DesignContext::class);
        $design->setArea(Area::Frontend);

        return $this->get('/');
    }

    /**
     * @param  array<string, string>  $data
     * @param  list<array<string, mixed>>  $children
     * @return array<string, mixed>
     */
    private function node(string $type, string $anchor, array $data, array $children = []): array
    {
        return ['uid' => $anchor, 'type' => $type, 'name' => $anchor, 'anchor' => $anchor, 'data' => $data, 'children' => $children];
    }

    public function test_administration(): void
    {
        $this->get('/admin/cms-pages')->assertRedirect('/admin/login');

        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');

        foreach (['/admin/cms-pages', '/admin/cms-pages/create', '/admin/cms-pages/1/edit', '/admin/cms-blocks', '/admin/cms-blocks/create'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->post('/admin/cms-pages', ['title' => 'Terms', 'identifier' => '', 'is_active' => 1, 'is_indexed' => 0, 'layout' => 'empty'])->assertRedirect();
        $this->assertDatabaseHas('cms_pages', ['identifier' => 'terms', 'is_indexed' => false, 'layout' => 'empty']);
        $this->get('/admin/cms-pages/1/edit')->assertSeeInOrder(['Enable Page', 'Page Title', 'Content', 'Edit with Page Builder', 'Search Engine Optimization', 'URL key', 'Design']);
        $this->post('/admin/cms-pages', ['title' => 'Bad', 'identifier' => 'bad', 'is_active' => 1, 'is_indexed' => 1, 'layout' => 'missing'])->assertSessionHasErrors('layout');
        // Addresses of the application are taken, and nothing is half saved.
        $this->post('/admin/cms-pages', ['title' => 'X', 'identifier' => 'admin/login', 'content' => '', 'is_active' => 1, 'is_indexed' => 1])->assertRedirect();
        $this->assertDatabaseMissing('cms_pages', ['identifier' => 'admin/login']);

        $this->post('/admin/cms-blocks', ['title' => 'Promo', 'code' => 'promo', 'content' => 'P', 'is_active' => 1])->assertRedirect();
        $this->get('/admin/cms-blocks/1/edit')->assertOk();

        $this->delete('/admin/cms-pages/1')->assertRedirect();
        $this->assertDatabaseHas('cms_pages', ['identifier' => 'home']);
        $this->delete('/admin/cms-pages/'.PageRecord::where('identifier', 'terms')->value('id'))->assertRedirect('/admin/cms-pages');
        $this->get('/terms')->assertNotFound();
    }
}
