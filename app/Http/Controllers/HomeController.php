<?php

namespace App\Http\Controllers;

use App\Support\ToolCatalog;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Home', [
            'seo' => [
                'title' => 'SignVault PDF — Free Privacy-First PDF Tools & Document E-Sign',
                'description' => 'E-sign, merge, split, compress, edit, convert, OCR, and protect PDFs 100% privately in your browser. Zero server uploads, instant results.',
            ],
            'tools' => ToolCatalog::summaries(),
            'categories' => ToolCatalog::CATEGORIES,
        ]);
    }
}
