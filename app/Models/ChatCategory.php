<?php

namespace App\Models;

use App\AI\Skills\AstrologySkill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatCategory extends Model
{
    protected $fillable = [
        'key',
        'label_en',
        'label_my',
        'point_cost_short',
        'point_cost_normal',
        'point_cost_long',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'point_cost_short' => 'integer',
            'point_cost_normal' => 'integer',
            'point_cost_long' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<ChatSubCategory, $this>
     */
    public function subCategories(): HasMany
    {
        return $this->hasMany(ChatSubCategory::class, 'chat_category_id')->ordered();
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
     * Resolve category-level point cost for a tier if configured.
     */
    public function resolvePointCost(?string $responseType = null): ?int
    {
        $tier = AstrologySkill::normalizeResponseType($responseType);
        $column = "point_cost_{$tier}";

        return $this->{$column} !== null ? (int) $this->{$column} : null;
    }

    /**
     * Return resolved point costs for all 3 response tiers (falling back to global settings).
     *
     * @return array{short: int, normal: int, long: int}
     */
    public function resolvedPointCosts(): array
    {
        if ($this->key === 'astrology') {
            $fallbackShort = (int) Setting::get('ai', 'point_cost_astrology_short', config('ai.point_costs.astrology_short', 10));
            $fallbackNormal = (int) Setting::get('ai', 'point_cost_astrology_normal', config('ai.point_costs.astrology_normal', 50));
            $fallbackLong = (int) Setting::get('ai', 'point_cost_astrology_long', config('ai.point_costs.astrology_long', 100));
        } else {
            $chatDefault = (int) Setting::get('ai', 'point_cost_chat', config('ai.point_costs.chat', 5));
            $fallbackShort = $chatDefault;
            $fallbackNormal = $chatDefault;
            $fallbackLong = $chatDefault;
        }

        return [
            'short' => $this->point_cost_short !== null ? (int) $this->point_cost_short : $fallbackShort,
            'normal' => $this->point_cost_normal !== null ? (int) $this->point_cost_normal : $fallbackNormal,
            'long' => $this->point_cost_long !== null ? (int) $this->point_cost_long : $fallbackLong,
        ];
    }
}
