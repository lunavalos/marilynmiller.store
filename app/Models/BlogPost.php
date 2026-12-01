<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BlogPost extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'recipes' => 'Recipes / Recetas',
        'nutrition' => 'Nutrition / Nutrición',
        'fitness' => 'Fitness & Workouts / Ejercicio',
        'wellness' => 'Wellness & Mindset / Bienestar',
    ];

    protected $fillable = [
        'author_id',
        'slug',
        'category',
        'title_en',
        'title_es',
        'excerpt_en',
        'excerpt_es',
        'content_en',
        'content_es',
        'featured_image',
        'visibility',
        'is_published',
        'published_at',
        'seo_title_en',
        'seo_title_es',
        'seo_description_en',
        'seo_description_es',
        'seo_keywords',
        'og_image',
        'canonical_url',
        'noindex',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'noindex' => 'boolean',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(Plan::class, 'blog_post_plan');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopePublicOnly(Builder $query): Builder
    {
        return $query->where('visibility', 'public');
    }

    public function scopeAccessibleByMember(Builder $query, ?int $planId): Builder
    {
        return $query->published()->where(function (Builder $q) use ($planId): void {
            $q->where('visibility', 'public')
                ->orWhere(function (Builder $privateQuery) use ($planId): void {
                    $privateQuery->where('visibility', 'private')
                        ->where(function (Builder $planQuery) use ($planId): void {
                            $planQuery->whereDoesntHave('plans');
                            if ($planId) {
                                $planQuery->orWhereHas('plans', fn (Builder $p) => $p->where('plans.id', $planId));
                            }
                        });
                });
        });
    }

    public function getEstimatedReadingMinutesAttribute(): int
    {
        $text = strip_tags((string) ($this->content_en ?: $this->content_es));
        $words = str_word_count($text);

        return max(1, (int) ceil($words / 200));
    }
}
