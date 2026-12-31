<?php

namespace App\Http\Controllers;

use App\Support\GuideCatalog;
use App\Support\ToolCatalog;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $baseUrl = rtrim(url('/'), '/');
        $lastMod = now()->toAtomString();

        $urls = [
            ['loc' => $baseUrl.'/', 'priority' => '1.0', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl.'/guides', 'priority' => '0.90', 'changefreq' => 'weekly'],
        ];

        foreach (ToolCatalog::all() as $tool) {
            $urls[] = [
                'loc' => $baseUrl.$tool['path'],
                'priority' => $tool['slug'] === 'sign-pdf' ? '0.95' : '0.85',
                'changefreq' => 'monthly',
            ];
        }

        foreach (GuideCatalog::summaries() as $guide) {
            $urls[] = [
                'loc' => $baseUrl.$guide['path'],
                'priority' => '0.85',
                'changefreq' => 'monthly',
            ];
        }

        foreach (['/about', '/privacy-policy', '/terms-of-service', '/contact'] as $staticPath) {
            $urls[] = [
                'loc' => $baseUrl.$staticPath,
                'priority' => '0.5',
                'changefreq' => 'yearly',
            ];
        }

        $xml = view('sitemap', compact('urls', 'lastMod'))->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
