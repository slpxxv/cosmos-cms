<?php

declare(strict_types=1);

namespace Cosmos\Cms\Tests;

use Cosmos\Cms\Application\Service\SaveBlock;
use Cosmos\Cms\Application\Service\SavePage;
use Cosmos\Cms\Application\Service\SaveSections;
use Cosmos\Cms\Infrastructure\Persistence\PageRecord;
use Cosmos\Cms\Infrastructure\Persistence\SectionRecord;
use Cosmos\Cms\UI\Section\VideoSection;
use Cosmos\Framework\Testing\TestCase;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\DesignContext;
use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_the_builder_saves_and_publishes_a_page(): void
    {
        $url = '/admin/cms-pages/1/builder';
        $this->get('/')->assertHeader('X-Cosmos-Cache', 'MISS');
        $this->putJson($url, [])->assertUnauthorized();

        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');
        $this->get($url)->assertOk()->assertSee('pb-data', false);
        $this->get('/admin/cms-pages/99/builder')->assertNotFound();
        $this->getJson("{$url}/media")->assertOk()->assertExactJson([]);

        $empty = SaveSections::revision([]);
        $nodes = [
            $this->node('heading', 'first', ['text' => 'First <b>', 'level' => 'h2', 'unknown' => 'x']),
            $this->node('row', 'columns', ['layout' => '1-1', 'gap' => 'small', 'padding' => 'none', 'background' => '#112233'], [
                ['column' => 1] + $this->node('text', 'right', ['content' => '<i>Right</i>']),
                ['column' => 0] + $this->node('button', 'left', ['label' => 'Left', 'link' => '/left']),
                ['active' => false] + $this->node('text', 'secret', ['content' => 'Hidden text']),
            ]),
        ];

        $this->postJson("{$url}/preview", ['nodes' => $nodes])->assertOk()
            ->assertSee('data-cms-id="first"', false)->assertSee('data-cms-column="1"', false)->assertDontSee('Hidden text');
        $this->assertDatabaseCount('cms_sections', 0);

        $revision = $this->putJson($url, ['revision' => $empty, 'nodes' => $nodes])->assertOk()->json('revision');
        $this->assertDatabaseCount('cms_sections', 5);
        $this->assertStringNotContainsString('unknown', (string) SectionRecord::query()->where('anchor', 'first')->value('data->unknown'));
        $this->putJson($url, ['revision' => $empty, 'nodes' => []])->assertConflict();

        $this->storefront()->assertSeeInOrder(['id="first"', 'First &lt;b&gt;</h2>', 'background:#112233', 'href="/left"', '<i>Right</i>'], false)
            ->assertDontSee('Hidden text')->assertDontSee('data-cms-', false);
        $this->app->make('auth')->guard('admin')->logout();
        $this->storefront()->assertHeader('X-Cosmos-Cache', 'MISS');
        $this->storefront()->assertHeader('X-Cosmos-Cache', 'HIT');

        $this->app->make(SaveSections::class)->handle(1, [], $revision);
        $this->storefront()->assertHeader('X-Cosmos-Cache', 'MISS')->assertDontSee('id="first"', false);
    }

    public function test_the_builder_refuses_wrong_elements(): void
    {
        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');
        $save = fn (array ...$nodes) => $this->putJson('/admin/cms-pages/1/builder', ['revision' => SaveSections::revision([]), 'nodes' => $nodes])->assertUnprocessable();
        $row = ['layout' => '1', 'gap' => 'none', 'padding' => 'none'];

        $save($this->node('button', 'a', ['label' => 'A', 'link' => 'javascript:alert(1)']))->assertJsonValidationErrorFor('a.link');
        $save($this->node('heading', 'a', ['text' => '', 'level' => 'h1']))->assertJsonValidationErrors(['a.text', 'a.level']);
        $save($this->node('image', 'a', ['media_id' => '7']))->assertJsonValidationErrorFor('a.media_id');
        $save($this->node('row', 'a', ['background' => 'red;x:y'] + $row))->assertJsonValidationErrorFor('a.background');
        $save($this->node('row', 'a', $row, [$this->node('row', 'b', $row)]))->assertJsonValidationErrorFor('b.type');
        $save($this->node('missing', 'a', []))->assertJsonValidationErrorFor('a.type');
        $save($this->node('divider', 'a', []), $this->node('divider', 'a', []));
        $save($this->node('divider', 'No spaces', []));
        $this->assertDatabaseCount('cms_sections', 0);
    }

    public function test_a_page_can_stay_out_of_search_results_and_change_its_layout(): void
    {
        $pages = $this->app->make(SavePage::class);
        $page = $pages->handle(null, ['title' => 'Landing', 'identifier' => 'landing', 'content' => 'x']);
        $this->get('/landing')->assertSee('page-header', false)->assertDontSee('noindex');
        $this->get('/sitemap.xml')->assertSee('/landing</loc>', false);

        $pages->handle($page->id(), ['title' => 'Landing', 'identifier' => 'landing', 'content' => 'x', 'is_indexed' => false, 'layout' => 'empty']);
        $this->get('/landing')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false)->assertDontSee('page-header', false);
        $this->get('/sitemap.xml')->assertDontSee('landing');
    }

    public function test_video_addresses(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', VideoSection::source('https://www.youtube.com/watch?t=1&v=dQw4w9WgXcQ')['src']);
        $this->assertSame('https://player.vimeo.com/video/123?dnt=1', VideoSection::source('https://vimeo.com/123')['src']);
        $this->assertSame('file', VideoSection::source('https://example.com/a.mp4')['kind']);
        $this->assertNull(VideoSection::source('https://example.com/page'));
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

        $this->post('/admin/cms-pages', ['title' => 'Terms', 'identifier' => 'terms', 'content' => 'T', 'is_active' => 1, 'is_indexed' => 0, 'layout' => 'empty'])->assertRedirect();
        $this->assertDatabaseHas('cms_pages', ['identifier' => 'terms', 'is_indexed' => false, 'layout' => 'empty']);
        $this->get('/admin/cms-pages/1/edit')->assertSeeInOrder(['General', 'Content', 'Edit with Page Builder', 'Search engine optimization', 'Design']);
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
