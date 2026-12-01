<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatCategory;
use App\Models\ChatSubCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ChatSubCategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $categoryId = $request->integer('chat_category_id') ?: null;
        $search = trim((string) $request->input('search', ''));

        $subCategories = ChatSubCategory::query()
            ->with('chatCategory')
            ->when($categoryId, fn ($q) => $q->where('chat_category_id', $categoryId))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('key', 'like', "%{$search}%")
                ->orWhere('label_en', 'like', "%{$search}%")
                ->orWhere('label_my', 'like', "%{$search}%")))
            ->orderBy('chat_category_id')
            ->ordered()
            ->get()
            ->map(function (ChatSubCategory $sub) {
                $data = $sub->toArray();
                $data['resolved_point_costs'] = $sub->resolvedPointCosts();
                $data['has_prompts'] = [
                    'short' => trim((string) $sub->system_prompt_short) !== '',
                    'normal' => trim((string) $sub->system_prompt_normal) !== '',
                    'long' => trim((string) $sub->system_prompt_long) !== '',
                ];

                return $data;
            });

        $categories = ChatCategory::query()
            ->ordered()
            ->get()
            ->map(fn (ChatCategory $cat) => [
                'id' => $cat->id,
                'key' => $cat->key,
                'label_en' => $cat->label_en,
                'label_my' => $cat->label_my,
                'resolved_point_costs' => $cat->resolvedPointCosts(),
            ]);

        return Inertia::render('admin/chat-sub-categories/index', [
            'subCategories' => $subCategories,
            'categories' => $categories,
            'filters' => [
                'chat_category_id' => $categoryId,
                'search' => $search,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $categories = ChatCategory::query()
            ->ordered()
            ->get()
            ->map(fn (ChatCategory $cat) => [
                'id' => $cat->id,
                'key' => $cat->key,
                'label_en' => $cat->label_en,
                'label_my' => $cat->label_my,
                'resolved_point_costs' => $cat->resolvedPointCosts(),
            ]);

        return Inertia::render('admin/chat-sub-categories/form', [
            'subCategory' => null,
            'categories' => $categories,
            'defaultCategoryId' => $request->integer('chat_category_id') ?: ($categories->first()['id'] ?? null),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        ChatSubCategory::create($validated);

        return to_route('admin.chat-sub-categories.index', [
            'chat_category_id' => $validated['chat_category_id'],
        ])->with('success', 'Chat sub-category created successfully.');
    }

    public function edit(ChatSubCategory $chatSubCategory): Response
    {
        $categories = ChatCategory::query()
            ->ordered()
            ->get()
            ->map(fn (ChatCategory $cat) => [
                'id' => $cat->id,
                'key' => $cat->key,
                'label_en' => $cat->label_en,
                'label_my' => $cat->label_my,
                'resolved_point_costs' => $cat->resolvedPointCosts(),
            ]);

        return Inertia::render('admin/chat-sub-categories/form', [
            'subCategory' => $chatSubCategory,
            'categories' => $categories,
            'defaultCategoryId' => $chatSubCategory->chat_category_id,
        ]);
    }

    public function update(Request $request, ChatSubCategory $chatSubCategory): RedirectResponse
    {
        $validated = $this->validatePayload($request, $chatSubCategory);

        $chatSubCategory->update($validated);

        return to_route('admin.chat-sub-categories.index', [
            'chat_category_id' => $validated['chat_category_id'],
        ])->with('success', 'Chat sub-category updated successfully.');
    }

    public function toggle(ChatSubCategory $chatSubCategory): RedirectResponse
    {
        $chatSubCategory->update([
            'is_active' => ! $chatSubCategory->is_active,
        ]);

        return back()->with('success', 'Sub-category status updated.');
    }

    public function toggleComingSoon(ChatSubCategory $chatSubCategory): RedirectResponse
    {
        $chatSubCategory->update([
            'is_coming_soon' => ! $chatSubCategory->is_coming_soon,
        ]);

        return back()->with('success', 'Sub-category coming soon flag updated.');
    }

    public function destroy(ChatSubCategory $chatSubCategory): RedirectResponse
    {
        $chatSubCategory->delete();

        return back()->with('success', 'Chat sub-category deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?ChatSubCategory $existing = null): array
    {
        $categoryId = $request->integer('chat_category_id');

        $uniqueKeyRule = Rule::unique('chat_sub_categories', 'key')
            ->where(fn ($query) => $query->where('chat_category_id', $categoryId));

        if ($existing) {
            $uniqueKeyRule->ignore($existing->id);
        }

        $validated = $request->validate([
            'chat_category_id' => ['required', 'integer', 'exists:chat_categories,id'],
            'key' => ['required', 'string', 'max:60', 'alpha_dash', $uniqueKeyRule],
            'label_en' => ['required', 'string', 'max:120'],
            'label_my' => ['required', 'string', 'max:120'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'description_my' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:32'],
            'system_prompt_short' => ['nullable', 'string', 'max:20000'],
            'system_prompt_normal' => ['nullable', 'string', 'max:20000'],
            'system_prompt_long' => ['nullable', 'string', 'max:20000'],
            'point_cost_short' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'point_cost_normal' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'point_cost_long' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
            'is_coming_soon' => ['boolean'],
        ]);

        $validated['key'] = strtolower($validated['key']);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_coming_soon'] = $request->boolean('is_coming_soon', false);
        $validated['point_cost_short'] = $validated['point_cost_short'] ?? null;
        $validated['point_cost_normal'] = $validated['point_cost_normal'] ?? null;
        $validated['point_cost_long'] = $validated['point_cost_long'] ?? null;

        return $validated;
    }
}
