<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Support\VideoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class LandingPageController extends Controller
{
    public function index(): Response
    {
        $pages = collect(LandingPage::ALLOWED_SLUGS)->map(function (string $slug) {
            $page = LandingPage::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => LandingPage::defaultNameFor($slug),
                    'content' => LandingPage::defaultsFor($slug),
                    'is_active' => true,
                ]
            );

            return [
                'id' => $page->id,
                'slug' => $page->slug,
                'name' => $page->name,
                'is_active' => $page->is_active,
                'content' => $page->resolvedContent(),
                'updated_at' => $page->updated_at?->toIso8601String(),
            ];
        })->values();

        return Inertia::render('admin/landing-pages/index', [
            'pages' => $pages,
        ]);
    }

    public function update(Request $request, string $slug): RedirectResponse
    {
        abort_unless(in_array($slug, LandingPage::ALLOWED_SLUGS, true), 404);

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'content' => 'required|array',
        ]);

        $page = LandingPage::firstOrCreate(
            ['slug' => $slug],
            [
                'name' => LandingPage::defaultNameFor($slug),
                'content' => LandingPage::defaultsFor($slug),
                'is_active' => true,
            ]
        );

        $page->update([
            'name' => $validated['name'] ?? $page->name,
            'is_active' => $request->boolean('is_active', true),
            'content' => $validated['content'],
        ]);

        return redirect()
            ->route('admin.landing-pages.index')
            ->with('success', "{$page->name} updated successfully.");
    }

    public function uploadMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|max:51200',
            'type' => 'required|in:image,video',
        ]);

        $file = $request->file('file');

        if ($validated['type'] === 'video') {
            $request->validate([
                'file' => 'mimes:mp4,webm,mov|max:51200',
            ]);

            $stored = VideoStorage::storeUploadedFile($file, 'LandingPages');

            return response()->json([
                'url' => $stored['url'],
            ]);
        }

        $request->validate([
            'file' => 'mimes:jpg,jpeg,png,webp,gif|max:10240',
        ]);

        $extension = $file->getClientOriginalExtension() ?: 'png';
        $path = $file->storeAs('LandingPages', Str::uuid().'.'.$extension, 'spaces');
        $url = Storage::disk('spaces')->url($path);

        return response()->json([
            'url' => $url,
        ]);
    }
}
