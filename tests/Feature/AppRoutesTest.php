<?php

namespace Tests\Feature;

use App\Support\GuideCatalog;
use App\Support\ToolCatalog;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AppRoutesTest extends TestCase
{
    public function test_homepage_renders_all_tools_and_canonical_without_laravel_suffix(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('tools', count(ToolCatalog::all()))
            ->has('categories', count(ToolCatalog::CATEGORIES))
            ->where('canonicalUrl', url('/'))
        );

        $html = $response->getContent();
        $this->assertStringContainsString('<link head-key="canonical" rel="canonical" inertia="canonical" href="'.url('/').'" />', $html);
        $this->assertStringNotContainsString('- Laravel', $html);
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
                ->where('canonicalUrl', url($tool['path']))
            );
        }
    }

    public function test_guides_index_renders_all_static_guides(): void
    {
        $guides = GuideCatalog::summaries();
        $this->assertCount(20, $guides);

        $categoryCounts = array_count_values(array_column($guides, 'category'));
        $this->assertCount(5, $categoryCounts);
        foreach ($categoryCounts as $category => $count) {
            $this->assertSame(4, $count, "Expected 4 guides in category {$category}");
        }

        $response = $this->get('/guides');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Guides/Index')
            ->has('guides', 20)
            ->has('categories', 6)
            ->where('canonicalUrl', url('/guides'))
        );
    }

    public function test_every_guide_page_renders_content_word_count_and_json_ld_schemas(): void
    {
        foreach (GuideCatalog::all() as $guide) {
            $minWords = ($guide['order'] ?? 999) <= 5 ? 850 : 750;
            $maxWords = ($guide['order'] ?? 999) <= 5 ? 1000 : 950;

            $this->assertGreaterThanOrEqual($minWords, $guide['word_count'], "Guide {$guide['slug']} is below {$minWords} words");
            $this->assertLessThanOrEqual($maxWords, $guide['word_count'], "Guide {$guide['slug']} exceeds {$maxWords} words");
            $this->assertGreaterThanOrEqual(3, count($guide['faqs']));

            $response = $this->get($guide['path']);
            $response->assertStatus(200);
            $response->assertInertia(fn (Assert $page) => $page
                ->component('Guides/Show')
                ->where('guide.slug', $guide['slug'])
                ->where('canonicalUrl', url($guide['path']))
                ->has('jsonLd', 3)
            );

            $html = $response->getContent();
            $this->assertStringContainsString('"@type":"Article"', $html);
            $this->assertStringContainsString('"@type":"BreadcrumbList"', $html);
            $this->assertStringContainsString('"@type":"FAQPage"', $html);
            $this->assertStringContainsString('<link head-key="canonical" rel="canonical" inertia="canonical" href="'.url($guide['path']).'" />', $html);
        }
    }

    public function test_sitemap_xml_lists_tools_guides_and_static_pages(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $content = $response->getContent();
        $this->assertStringContainsString('<urlset', $content);
        $this->assertStringContainsString('/sign-pdf', $content);
        $this->assertStringContainsString('/image-to-text', $content);
        $this->assertStringContainsString('/guides</loc>', $content);
        foreach (GuideCatalog::summaries() as $guide) {
            $this->assertStringContainsString($guide['path'].'</loc>', $content);
        }
        $this->assertStringContainsString('/privacy-policy', $content);
    }

    public function test_robots_txt_allows_public_blocks_private_and_references_sitemap(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertIsString($robots);
        $this->assertStringContainsString('Allow: /', $robots);
        $this->assertStringContainsString('Disallow: /admin/', $robots);
        $this->assertStringContainsString('Disallow: /api/', $robots);
        $this->assertStringContainsString('Sitemap: /sitemap.xml', $robots);
    }

    public function test_static_pages_and_contact_submission(): void
    {
        foreach (['/about', '/privacy-policy', '/terms-of-service', '/contact'] as $path) {
            $res = $this->get($path);
            $res->assertStatus(200);
            $this->assertStringContainsString('href="'.url($path).'"', $res->getContent());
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
