<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Plan extends Model
{
    protected $fillable = [
        'name_en',
        'name_es',
        'slug',
        'price',
        'billing_cycle',
        'description_en',
        'description_es',
        'landing_eyebrow_en',
        'landing_eyebrow_es',
        'landing_cta_text_en',
        'landing_cta_text_es',
        'landing_hero_image',
        'features',
        'faqs',
        'is_active',
        'is_featured',
        'sort_order',
        'stripe_payment_link',
    ];

    protected $casts = [
        'features' => 'array',
        'faqs' => 'array',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Plan $plan): void {
            if (blank($plan->slug) && filled($plan->name_en)) {
                $base = Str::slug($plan->name_en) ?: 'plan';
                $slug = $base;
                $suffix = 2;

                while (static::query()
                    ->where('slug', $slug)
                    ->when($plan->exists, fn ($q) => $q->where('id', '!=', $plan->id))
                    ->exists()) {
                    $slug = $base.'-'.$suffix;
                    $suffix++;
                }

                $plan->slug = $slug;
            }
        });
    }

    public function sessions()
    {
        return $this->belongsToMany(Session::class, 'plan_service_session');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class);
    }

    public function videos()
    {
        return $this->belongsToMany(Video::class);
    }

    public function liveEvents()
    {
        return $this->belongsToMany(LiveEvent::class);
    }

    public function blogPosts()
    {
        return $this->belongsToMany(BlogPost::class, 'blog_post_plan');
    }
}
