<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;

class PlanController extends Controller
{
    public function show(string $slug): JsonResponse
    {
        $plan = Plan::query()
            ->where('slug', $slug)
            ->firstOrFail();

        $otherPlans = Plan::query()
            ->where('is_active', true)
            ->where('id', '!=', $plan->id)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Plan $other): array => $this->formatPlan($other))
            ->values();

        return response()->json([
            'data' => $this->formatPlan($plan),
            'other_plans' => $otherPlans,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatPlan(Plan $plan): array
    {
        return [
            'id' => $plan->id,
            'slug' => $plan->slug,
            'name_en' => $plan->name_en,
            'name_es' => $plan->name_es,
            'price' => $plan->price,
            'billing_cycle' => $plan->billing_cycle,
            'description_en' => $plan->description_en,
            'description_es' => $plan->description_es,
            'landing_eyebrow_en' => $plan->landing_eyebrow_en,
            'landing_eyebrow_es' => $plan->landing_eyebrow_es,
            'landing_cta_text_en' => $plan->landing_cta_text_en,
            'landing_cta_text_es' => $plan->landing_cta_text_es,
            'landing_hero_image' => $plan->landing_hero_image ? asset('storage/'.$plan->landing_hero_image) : null,
            'features' => $plan->features ?? [],
            'faqs' => $plan->faqs ?? [],
            'is_active' => (bool) $plan->is_active,
            'is_featured' => (bool) $plan->is_featured,
            'stripe_payment_link' => $plan->stripe_payment_link,
        ];
    }
}
