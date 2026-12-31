<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class GuideCatalog
{
    /**
     * Load and parse all static file-based guides from resources/content/guides.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $directory = resource_path('content/guides');
        if (! File::isDirectory($directory)) {
            return [];
        }

        $guides = [];
        foreach (File::files($directory) as $file) {
            if ($file->getExtension() !== 'md') {
                continue;
            }

            $guides[] = self::parseFile($file->getPathname());
        }

        usort($guides, fn (array $a, array $b): int => ($a['order'] ?? 999) <=> ($b['order'] ?? 999));

        return $guides;
    }

    /**
     * Lightweight summaries for the /guides index page.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function summaries(): array
    {
        return array_map(fn (array $guide): array => [
            'slug' => $guide['slug'],
            'path' => $guide['path'],
            'title' => $guide['title'],
            'summary' => $guide['summary'],
            'category' => $guide['category'],
            'reading_time' => $guide['reading_time'],
            'reading_minutes' => $guide['reading_minutes'],
            'word_count' => $guide['word_count'],
            'published_at' => $guide['published_at'],
            'updated_at' => $guide['updated_at'],
            'author' => $guide['author'],
        ], self::all());
    }

    /**
     * Find a single guide by its URL slug.
     *
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        foreach (self::all() as $guide) {
            if ($guide['slug'] === $slug) {
                return $guide;
            }
        }

        return null;
    }

    /**
     * Distinct categories ordered for filter tabs.
     *
     * @return array<int, string>
     */
    public static function categories(): array
    {
        $categories = ['All'];
        foreach (self::all() as $guide) {
            $category = $guide['category'] ?? null;
            if ($category && ! in_array($category, $categories, true)) {
                $categories[] = $category;
            }
        }

        return $categories;
    }

    /**
     * Parse a single Markdown guide file with JSON frontmatter.
     *
     * @return array<string, mixed>
     */
    protected static function parseFile(string $path): array
    {
        $raw = File::get($path);

        if (! preg_match('/\A---json\s*\R(.*?)\R---\s*\R(.*)\z/s', $raw, $matches)) {
            throw new RuntimeException("Invalid guide frontmatter in [{$path}]. Expected ---json ... --- header.");
        }

        $meta = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $markdown = trim($matches[2]);
        $html = Str::markdown($markdown, [
            'html_input' => 'allow',
            'allow_unsafe_links' => false,
        ]);

        $plainBody = trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');
        $bodyWordCount = str_word_count($plainBody);

        $faqs = $meta['faqs'] ?? [];
        $faqText = '';
        foreach ($faqs as $faq) {
            $faqText .= ' '.($faq['q'] ?? '').' '.($faq['a'] ?? '');
        }
        $totalWordCount = $bodyWordCount + str_word_count(trim($faqText));
        $readingMinutes = max(1, (int) ceil($totalWordCount / 200));

        $relatedTools = collect($meta['related_tools'] ?? [])
            ->map(fn (string $toolSlug): ?array => ToolCatalog::findBySlug($toolSlug))
            ->filter()
            ->map(fn (array $tool): array => [
                'slug' => $tool['slug'],
                'path' => $tool['path'],
                'name' => $tool['name'],
                'tagline' => $tool['tagline'],
                'icon' => $tool['icon'],
                'accent' => $tool['accent'],
            ])
            ->values()
            ->all();

        $slug = (string) ($meta['slug'] ?? pathinfo($path, PATHINFO_FILENAME));

        return [
            'order' => (int) ($meta['order'] ?? 999),
            'slug' => $slug,
            'path' => '/guides/'.$slug,
            'title' => (string) $meta['title'],
            'summary' => (string) $meta['summary'],
            'category' => (string) $meta['category'],
            'seo_title' => (string) ($meta['seo_title'] ?? $meta['title'].' | SignVault PDF'),
            'seo_description' => (string) ($meta['seo_description'] ?? $meta['summary']),
            'author' => (string) ($meta['author'] ?? 'SignVault PDF Editorial Team'),
            'published_at' => (string) ($meta['published_at'] ?? '2026-12-01'),
            'updated_at' => (string) ($meta['updated_at'] ?? $meta['published_at'] ?? '2026-12-01'),
            'body_html' => $html,
            'faqs' => $faqs,
            'related_tools' => $relatedTools,
            'body_word_count' => $bodyWordCount,
            'word_count' => $totalWordCount,
            'reading_minutes' => $readingMinutes,
            'reading_time' => $readingMinutes.' min read',
        ];
    }
}
