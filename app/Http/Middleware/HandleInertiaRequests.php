<?php

namespace App\Http\Middleware;

use App\Support\ToolCatalog;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => 'SignVault PDF',
            'canonicalUrl' => fn () => $request->url(),
            'ads' => config('ads'),
            'allTools' => fn () => ToolCatalog::summaries(),
            'categories' => ToolCatalog::CATEGORIES,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
            ],
        ];
    }
}
