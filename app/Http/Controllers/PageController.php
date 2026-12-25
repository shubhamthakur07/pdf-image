<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function about(): Response
    {
        return Inertia::render('Static/About', [
            'seo' => [
                'title' => 'About Us — SignVault PDF',
                'description' => 'Learn how SignVault PDF delivers fast, private, client-side PDF editing and e-signing directly in your browser.',
            ],
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('Static/PrivacyPolicy', [
            'seo' => [
                'title' => 'Privacy Policy — SignVault PDF',
                'description' => 'Zero-upload privacy policy: your PDFs, signatures, and images stay inside your browser unless you opt into server conversion.',
            ],
        ]);
    }

    public function terms(): Response
    {
        return Inertia::render('Static/TermsOfService', [
            'seo' => [
                'title' => 'Terms of Service — SignVault PDF',
                'description' => 'Terms of Service for using SignVault PDF browser-based PDF tools and e-signature utilities.',
            ],
        ]);
    }

    public function contact(): Response
    {
        return Inertia::render('Static/Contact', [
            'seo' => [
                'title' => 'Contact Us — SignVault PDF',
                'description' => 'Get in touch with the SignVault PDF team for feedback, partnerships, or enterprise adapter questions.',
            ],
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        return back()->with('success', 'Thank you! Your message has been received. We typically respond within 1–2 business days.');
    }
}
