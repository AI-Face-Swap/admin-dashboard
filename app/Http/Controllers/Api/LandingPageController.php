<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use Illuminate\Http\JsonResponse;

class LandingPageController extends Controller
{
    /**
     * List all active landing pages with their resolved content.
     */
    public function index(): JsonResponse
    {
        $pages = collect(LandingPage::ALLOWED_SLUGS)->map(function (string $slug) {
            $page = LandingPage::query()->where('slug', $slug)->first();

            return [
                'slug' => $slug,
                'name' => $page?->name ?? LandingPage::defaultNameFor($slug),
                'is_active' => $page?->is_active ?? true,
                'content' => $page ? $page->resolvedContent() : LandingPage::defaultsFor($slug),
                'updated_at' => $page?->updated_at?->toIso8601String(),
            ];
        })->values();

        return response()->json([
            'data' => $pages,
        ]);
    }

    /**
     * Get a single landing page's resolved content by slug (`ai-baydin`, `ai-video`, `ai-image`).
     */
    public function show(string $slug): JsonResponse
    {
        if (! in_array($slug, LandingPage::ALLOWED_SLUGS, true)) {
            return response()->json([
                'message' => "Landing page '{$slug}' not found.",
            ], 404);
        }

        $page = LandingPage::query()->where('slug', $slug)->first();

        return response()->json([
            'data' => [
                'slug' => $slug,
                'name' => $page?->name ?? LandingPage::defaultNameFor($slug),
                'is_active' => $page?->is_active ?? true,
                'content' => $page ? $page->resolvedContent() : LandingPage::defaultsFor($slug),
                'updated_at' => $page?->updated_at?->toIso8601String(),
            ],
        ]);
    }
}
