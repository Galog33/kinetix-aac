<?php

namespace Tests\Feature;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class DocumentationPagesTest extends TestCase
{
    public function test_all_four_documentation_pages_are_served_as_html(): void
    {
        foreach (['index', 'features', 'rules', 'changelog'] as $page) {
            $response = $this->get('/documentation/'.$page.'.html');

            $response->assertOk()->assertHeaderContains('Content-Type', 'text/html');
            $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);
            $html = file_get_contents($response->baseResponse->getFile()->getPathname());
            $this->assertStringContainsString('lang="en"', $html);
            $this->assertStringContainsString('href="/"', $html);
        }
    }

    public function test_documentation_menu_links_are_rendered_on_the_game_website(): void
    {
        config(['app.locale' => 'en']);
        $this->get('/legal/rules')->assertOk()
            ->assertSee('Documentation')
            ->assertSee('/documentation/index.html')
            ->assertSee('/documentation/features.html')
            ->assertSee('/documentation/rules.html')
            ->assertSee('/documentation/changelog.html');
    }

    public function test_unknown_documentation_page_returns_404(): void
    {
        $this->get('/documentation/unknown.html')->assertNotFound();
    }
}
