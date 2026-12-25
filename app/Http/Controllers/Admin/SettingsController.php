<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Settings\Actions\UpdateAnnouncement;
use App\Domain\Settings\Actions\UpdateHomeImage;
use App\Domain\Settings\SiteSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnnouncementRequest;
use App\Http\Requests\Admin\HomeImageRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** NAV-6 and HOME-1: the announcement bar and home page images. */
final class SettingsController extends Controller
{
    public function edit(SiteSettings $settings): Response
    {
        Gate::authorize('update', Product::class);

        $announcement = $settings->get('announcement') ?? [
            'text' => config('store.announcement.text'),
            'href' => config('store.announcement.href'),
            'visible' => true,
        ];
        $image = function (array $value): array {
            $path = $value['path'];

            return ['url' => $path === null ? null : Storage::disk((string) config('store.image_disk'))->url($path), 'alt' => $value['alt']];
        };

        return Inertia::render('admin/settings', [
            'announcement' => [
                'text' => (string) ($announcement['text'] ?? ''),
                'href' => (string) ($announcement['href'] ?? ''),
                'visible' => (bool) ($announcement['visible'] ?? true),
            ],
            'images' => [
                'home_hero' => $image($settings->homeHero()),
                'home_story' => $image($settings->homeStory()),
            ],
        ]);
    }

    public function updateAnnouncement(AnnouncementRequest $request, UpdateAnnouncement $update): RedirectResponse
    {
        Gate::authorize('update', Product::class);

        $update->handle(
            $request->string('text')->toString(),
            $request->filled('href') ? $request->string('href')->toString() : null,
            $request->boolean('visible'),
        );

        return back()->with('status', 'Announcement saved. It shows in the store now.');
    }

    public function updateHomeImage(HomeImageRequest $request, UpdateHomeImage $update): RedirectResponse
    {
        Gate::authorize('update', Product::class);

        $file = $request->file('image');

        $update->handle(
            $request->string('key')->toString(),
            $file instanceof UploadedFile ? (string) $file->getRealPath() : null,
            $request->string('alt')->toString(),
        );

        return back()->with('status', 'Home page picture saved.');
    }
}
