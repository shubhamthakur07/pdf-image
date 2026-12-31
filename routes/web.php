<?php

use App\Http\Controllers\ConverterController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\ToolController;
use App\Support\ToolCatalog;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Dynamic SEO Sitemap
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Static File-Based Editorial Guides
Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
Route::get('/guides/{slug}', [GuideController::class, 'show'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('guides.show');

// Tool Suite Routes
foreach (ToolCatalog::all() as $tool) {
    $slug = $tool['slug'];
    Route::get($tool['path'], [ToolController::class, 'show'])
        ->defaults('slug', $slug)
        ->name('tools.'.$slug);
}

// Optional Server-Side Office / LibreOffice Adapter Endpoints
Route::prefix('api/convert')->group(function (): void {
    Route::get('/capabilities', [ConverterController::class, 'capabilities'])->name('api.convert.capabilities');
    Route::post('/office-to-pdf', [ConverterController::class, 'officeToPdf'])->name('api.convert.office-to-pdf');
    Route::post('/pdf-to-word', [ConverterController::class, 'pdfToWord'])->name('api.convert.pdf-to-word');
});

// Privacy & Legal Static Pages
Route::get('/about', [PageController::class, 'about'])->name('pages.about');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms-of-service', [PageController::class, 'terms'])->name('pages.terms');
Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');
Route::post('/contact', [PageController::class, 'submitContact'])->name('pages.contact.submit');
