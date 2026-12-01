<?php

namespace App\Models;

use App\AI\Skills\AstrologySkill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatSubCategory extends Model
{
    protected $fillable = [
        'chat_category_id',
        'key',
        'label_en',
        'label_my',
        'description_en',
        'description_my',
        'icon',
        'system_prompt_short',
        'system_prompt_normal',
        'system_prompt_long',
        'point_cost_short',
        'point_cost_normal',
        'point_cost_long',
        'sort_order',
        'is_active',
        'is_coming_soon',
    ];

    protected function casts(): array
    {
        return [
            'chat_category_id' => 'integer',
            'point_cost_short' => 'integer',
            'point_cost_normal' => 'integer',
            'point_cost_long' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_coming_soon' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ChatCategory, $this>
     */
    public function chatCategory(): BelongsTo
    {
        return $this->belongsTo(ChatCategory::class, 'chat_category_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Resolve custom system prompt for the requested response tier (short|normal|long).
     * Returns null if not configured so callers fall back to the parent skill default.
     */
    public function resolveSystemPrompt(?string $responseType = null): ?string
    {
        $tier = AstrologySkill::normalizeResponseType($responseType);
        $column = "system_prompt_{$tier}";
        $prompt = trim((string) ($this->{$column} ?? ''));

        if ($prompt !== '') {
            return $prompt;
        }

        // Fall back to normal prompt if specific tier is empty
        $normal = trim((string) ($this->system_prompt_normal ?? ''));

        return $normal !== '' ? $normal : null;
    }

    /**
     * Resolve effective point cost for the requested response tier (short|normal|long).
     * Priority: sub-category override -> parent category cost -> global fallback.
     */
    public function resolvePointCost(?string $responseType = null): ?int
    {
        $tier = AstrologySkill::normalizeResponseType($responseType);
        $column = "point_cost_{$tier}";

        if ($this->{$column} !== null) {
            return (int) $this->{$column};
        }

        $parent = $this->relationLoaded('chatCategory')
            ? $this->chatCategory
            : $this->chatCategory()->first();

        return $parent?->resolvePointCost($tier);
    }

    /**
     * Return resolved point costs for all 3 response tiers.
     *
     * @return array{short: int, normal: int, long: int}
     */
    public function resolvedPointCosts(): array
    {
        $parent = $this->relationLoaded('chatCategory')
            ? $this->chatCategory
            : $this->chatCategory()->first();

        $parentDefaults = $parent ? $parent->resolvedPointCosts() : [
            'short' => (int) Setting::get('ai', 'point_cost_astrology_short', config('ai.point_costs.astrology_short', 10)),
            'normal' => (int) Setting::get('ai', 'point_cost_astrology_normal', config('ai.point_costs.astrology_normal', 50)),
            'long' => (int) Setting::get('ai', 'point_cost_astrology_long', config('ai.point_costs.astrology_long', 100)),
        ];

        return [
            'short' => $this->point_cost_short !== null ? (int) $this->point_cost_short : $parentDefaults['short'],
            'normal' => $this->point_cost_normal !== null ? (int) $this->point_cost_normal : $parentDefaults['normal'],
            'long' => $this->point_cost_long !== null ? (int) $this->point_cost_long : $parentDefaults['long'],
        ];
    }
}
