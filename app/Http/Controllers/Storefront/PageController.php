<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ContactRequest;
use App\Models\ContactMessage;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** PAGE-1, PAGE-4, PAGE-7, PAGE-8: About, Contact, FAQ, Shipping and Returns. */
final class PageController extends Controller
{
    public function show(string $slug): Response
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();

        return Inertia::render('storefront/page', [
            'page' => [
                'slug' => $page->slug,
                'title' => $page->title,
                'intro' => $page->body['intro'] ?? null,
                'placeholder' => (bool) ($page->body['placeholder'] ?? false),
                'sections' => $page->body['sections'] ?? [],
            ],
        ]);
    }

    public function contact(): Response
    {
        return Inertia::render('storefront/contact', [
            'business' => config('store.business'),
        ]);
    }

    public function sendMessage(ContactRequest $request): RedirectResponse
    {
        ContactMessage::query()->create($request->validated());

        return back()->with('status', 'Thank you. We reply within one working day.');
    }
}
