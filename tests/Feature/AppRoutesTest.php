<?php

namespace Tests\Feature;

use App\Support\ToolCatalog;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AppRoutesTest extends TestCase
{
    public function test_homepage_renders_all_tools(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('tools', count(ToolCatalog::all()))
            ->has('categories', count(ToolCatalog::CATEGORIES))
        );
    }

    public function test_every_tool_route_renders_inertia_page_and_seo(): void
    {
        foreach (ToolCatalog::all() as $tool) {
            $response = $this->get($tool['path']);

            $response->assertStatus(200);
            $response->assertInertia(fn (Assert $page) => $page
                ->component($tool['component'])
                ->where('tool.slug', $tool['slug'])
                ->where('seo.title', $tool['seo_title'])
                ->where('seo.description', $tool['seo_description'])
            );
        }
    }

    public function test_sitemap_xml_lists_all_tools_and_static_pages(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $content = $response->getContent();
        $this->assertStringContainsString('<urlset', $content);
        $this->assertStringContainsString('/sign-pdf', $content);
        $this->assertStringContainsString('/image-to-text', $content);
        $this->assertStringContainsString('/privacy-policy', $content);
    }

    public function test_static_pages_and_contact_submission(): void
    {
        foreach (['/about', '/privacy-policy', '/terms-of-service', '/contact'] as $path) {
            $this->get($path)->assertStatus(200);
        }

        $post = $this->post('/contact', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'subject' => 'Integration Inquiry',
            'message' => 'Testing the contact form endpoint.',
        ]);

        $post->assertRedirect();
        $post->assertSessionHas('success');
    }

    public function test_converter_capabilities_endpoint_returns_json(): void
    {
        $response = $this->getJson('/api/convert/capabilities');

        $response->assertStatus(200)
            ->assertJsonStructure(['libreoffice_available']);
    }

    public function test_converter_adapter_validates_and_reports_status(): void
    {
        $this->postJson('/api/convert/office-to-pdf', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);

        $fakeDocx = UploadedFile::fake()->create('sample.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $res = $this->postJson('/api/convert/office-to-pdf', ['file' => $fakeDocx]);
        $this->assertTrue(in_array($res->getStatusCode(), [200, 422, 501], true));
    }
}
