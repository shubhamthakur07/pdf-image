<?php

namespace App\Http\Controllers;

use App\Support\GuideCatalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuideController extends Controller
{
    public function index(): Response
    {
        $guides = GuideCatalog::summaries();

        return Inertia::render('Guides/Index', [
            'guides' => $guides,
            'categories' => GuideCatalog::categories(),
            'seo' => [
                'title' => 'PDF & E-Signature Guides — SignVault PDF',
                'description' => 'Practical, step-by-step guides for US and UK users on signing PDFs online, e-signature laws (ESIGN & eIDAS), image signatures, PDF security, and lossless compression.',
                'og_type' => 'website',
            ],
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $guide = GuideCatalog::findBySlug($slug);

        abort_if($guide === null, 404);

        $baseUrl = rtrim(url('/'), '/');
        $canonicalUrl = $request->url();

        $relatedGuides = collect(GuideCatalog::summaries())
            ->reject(fn (array $item): bool => $item['slug'] === $slug)
            ->take(3)
            ->values()
            ->all();

        $jsonLd = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $guide['title'],
                'description' => $guide['seo_description'],
                'articleSection' => $guide['category'],
                'wordCount' => $guide['word_count'],
                'datePublished' => $guide['published_at'].'T09:00:00+00:00',
                'dateModified' => $guide['updated_at'].'T09:00:00+00:00',
                'mainEntityOfPage' => [
                    '@type' => 'WebPage',
                    '@id' => $canonicalUrl,
                ],
                'author' => [
                    '@type' => 'Organization',
                    'name' => $guide['author'],
                    'url' => $baseUrl.'/about',
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => 'SignVault PDF',
                    'url' => $baseUrl,
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Home',
                        'item' => $baseUrl.'/',
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => 'Guides',
                        'item' => $baseUrl.'/guides',
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => $guide['title'],
                        'item' => $canonicalUrl,
                    ],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn (array $faq): array => [
                    '@type' => 'Question',
                    'name' => $faq['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $faq['a'],
                    ],
                ], $guide['faqs']),
            ],
        ];

        return Inertia::render('Guides/Show', [
            'guide' => $guide,
            'relatedGuides' => $relatedGuides,
            'jsonLd' => $jsonLd,
            'seo' => [
                'title' => $guide['seo_title'],
                'description' => $guide['seo_description'],
                'og_type' => 'article',
            ],
        ]);
    }
}
