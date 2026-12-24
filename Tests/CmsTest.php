<?php

declare(strict_types=1);

namespace Cosmos\Cms\Tests;

use Cosmos\Cms\Application\Service\SaveBlock;
use Cosmos\Cms\Application\Service\SavePage;
use Cosmos\Cms\Infrastructure\Persistence\PageRecord;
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

    public function test_a_page_is_built_from_sections(): void
    {
        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $admin = AdminUserRecord::findOrFail($user->id);
        $this->get('/')->assertHeader('X-Cosmos-Cache', 'MISS');
        $this->post('/admin/cms-pages/1/sections?type=text', $this->section('First'))->assertRedirect('/admin/login');

        $this->actingAs($admin, 'admin');
        $this->get('/admin/cms-pages/1/edit')->assertOk()->assertSee('This page has no sections yet.');
        $this->get('/admin/cms-pages/1/sections/create?type=text')->assertOk();
        $this->get('/admin/cms-pages/1/sections/create?type=unknown')->assertNotFound();

        $this->post('/admin/cms-pages/1/sections?type=text', $this->section('First'))->assertRedirect('/admin/cms-pages/1/sections/1/edit');
        $this->post('/admin/cms-pages/1/sections?type=text', $this->section('Second'))->assertRedirect('/admin/cms-pages/1/sections/2/edit');
        $this->get('/admin/cms-pages/1/sections/2/edit')->assertOk()->assertSee('second');
        $this->post('/admin/cms-pages/1/sections?type=text', $this->section('First'));
        $this->post('/admin/cms-pages/1/sections?type=text', ['section_anchor' => 'No spaces'] + $this->section('Third'));
        $this->assertDatabaseCount('cms_sections', 2);

        $this->storefront()->assertSeeInOrder(['id="first"', '<h2>First &lt;b&gt;</h2>', '<i>First</i>', 'id="second"'], false);
        $this->post('/admin/cms-pages/1/sections/2/move/up')->assertRedirect('/admin/cms-pages/1/edit#sections');
        $this->storefront()->assertSeeInOrder(['id="second"', 'id="first"'], false);
        $this->post('/admin/cms-pages/1/sections/2/toggle')->assertRedirect();
        $this->storefront()->assertDontSee('id="second"', false);

        $this->put('/admin/cms-pages/1/sections/1', $this->section('Changed'))->assertRedirect();
        $this->app->make('auth')->guard('admin')->logout();
        $this->storefront()->assertHeader('X-Cosmos-Cache', 'MISS')->assertSee('id="changed"', false);
        $this->storefront()->assertHeader('X-Cosmos-Cache', 'HIT');

        $this->actingAs($admin, 'admin');
        $other = $this->app->make(SavePage::class)->handle(null, ['title' => 'Other', 'identifier' => 'other', 'content' => '']);
        $this->delete("/admin/cms-pages/{$other->id()}/sections/1")->assertNotFound();
        $this->delete('/admin/cms-pages/1/sections/1')->assertRedirect();
        $this->app->make('auth')->guard('admin')->logout();
        $this->storefront()->assertDontSee('id="changed"', false);
    }

    private function storefront(): TestResponse
    {
        // The area is chosen once per process; the previous request was in the administration.
        $design = $this->app->make(DesignContext::class);
        $design->setArea(Area::Frontend);

        return $this->get('/');
    }

    /** @return array<string, mixed> */
    private function section(string $name): array
    {
        return [
            'section_name' => $name, 'section_anchor' => strtolower($name), 'section_active' => 1,
            'heading' => "{$name} <b>", 'content' => "<i>{$name}</i>",
        ];
    }

    public function test_administration(): void
    {
        $this->get('/admin/cms-pages')->assertRedirect('/admin/login');

        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');

        foreach (['/admin/cms-pages', '/admin/cms-pages/create', '/admin/cms-pages/1/edit', '/admin/cms-blocks', '/admin/cms-blocks/create'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->post('/admin/cms-pages', ['title' => 'Terms', 'identifier' => 'terms', 'content' => 'T', 'is_active' => 1])->assertRedirect();
        $this->assertDatabaseHas('cms_pages', ['identifier' => 'terms']);
        // Addresses of the application are taken, and nothing is half saved.
        $this->post('/admin/cms-pages', ['title' => 'X', 'identifier' => 'admin/login', 'content' => '', 'is_active' => 1])->assertRedirect();
        $this->assertDatabaseMissing('cms_pages', ['identifier' => 'admin/login']);

        $this->post('/admin/cms-blocks', ['title' => 'Promo', 'code' => 'promo', 'content' => 'P', 'is_active' => 1])->assertRedirect();
        $this->get('/admin/cms-blocks/1/edit')->assertOk();

        $this->delete('/admin/cms-pages/1')->assertRedirect();
        $this->assertDatabaseHas('cms_pages', ['identifier' => 'home']);
        $this->delete('/admin/cms-pages/'.PageRecord::where('identifier', 'terms')->value('id'))->assertRedirect('/admin/cms-pages');
        $this->get('/terms')->assertNotFound();
    }
}
