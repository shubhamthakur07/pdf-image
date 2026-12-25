<?php

namespace App\Http\Controllers;

use App\Support\ToolCatalog;
use Inertia\Inertia;
use Inertia\Response;

class ToolController extends Controller
{
    public function show(string $slug): Response
    {
        $tool = ToolCatalog::findBySlug($slug);

        abort_if($tool === null, 404);

        $nextActions = collect($tool['next_actions'] ?? [])
            ->map(fn (string $nextSlug) => ToolCatalog::findBySlug($nextSlug))
            ->filter()
            ->map(fn (array $t) => [
                'slug' => $t['slug'],
                'path' => $t['path'],
                'name' => $t['name'],
                'icon' => $t['icon'],
                'accent' => $t['accent'],
            ])
            ->values()
            ->all();

        return Inertia::render($tool['component'], [
            'tool' => $tool,
            'nextActions' => $nextActions,
            'seo' => [
                'title' => $tool['seo_title'],
                'description' => $tool['seo_description'],
            ],
        ]);
    }
}
