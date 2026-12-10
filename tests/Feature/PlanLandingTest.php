<?php

namespace Tests\Feature;

use App\Filament\Resources\PlanResource\Pages\CreatePlan;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlanLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_plan_with_slug_landing_fields_and_faqs(): void
    {
        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole($role);

        Livewire::actingAs($admin)
            ->test(CreatePlan::class)
            ->fillForm([
                'name_en' => 'Summer Sculpt Challenge',
                'name_es' => 'Reto Summer Sculpt',
                'slug' => 'summer-sculpt-challenge',
                'price' => 149.00,
                'billing_cycle' => 'every_4_weeks',
                'stripe_payment_link' => 'https://buy.stripe.com/test_123',
                'description_en' => 'Transform your strength in 4 weeks.',
                'description_es' => 'Transforma tu fuerza en 4 semanas.',
                'landing_eyebrow_en' => 'Limited Spots',
                'landing_eyebrow_es' => 'Cupo Limitado',
                'landing_cta_text_en' => 'Join the Challenge',
                'landing_cta_text_es' => 'Únete al Reto',
                'features' => [
                    ['feature_en' => 'Unlimited group sessions', 'feature_es' => 'Sesiones grupales ilimitadas'],
                ],
                'faqs' => [
                    [
                        'question_en' => 'Is it beginner friendly?',
                        'question_es' => '¿Es apto para principiantes?',
                        'answer_en' => 'Yes, all movements are scaled to your level.',
                        'answer_es' => 'Sí, todos los ejercicios se adaptan a tu nivel.',
                    ],
                ],
                'is_active' => true,
                'is_featured' => true,
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $plan = Plan::where('slug', 'summer-sculpt-challenge')->first();
        $this->assertNotNull($plan);
        $this->assertSame('Limited Spots', $plan->landing_eyebrow_en);
        $this->assertCount(1, $plan->faqs);
        $this->assertSame('Is it beginner friendly?', $plan->faqs[0]['question_en']);
    }

    public function test_plan_api_returns_plan_landing_data_and_other_active_plans(): void
    {
        $targetPlan = Plan::create([
            'name_en' => 'Group Training Membership',
            'name_es' => 'Membresía Grupal',
            'slug' => 'group-training-membership',
            'price' => 149.00,
            'billing_cycle' => 'every_4_weeks',
            'description_en' => 'Full membership',
            'landing_hero_image' => 'plans/group-hero.jpg',
            'features' => [
                ['feature_en' => 'Live classes', 'feature_es' => 'Clases en vivo'],
            ],
            'faqs' => [
                [
                    'question_en' => 'Can I cancel?',
                    'question_es' => '¿Puedo cancelar?',
                    'answer_en' => 'Yes, anytime.',
                    'answer_es' => 'Sí, cuando quieras.',
                ],
            ],
            'stripe_payment_link' => 'https://buy.stripe.com/group',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $otherActivePlan = Plan::create([
            'name_en' => 'Drop-In Class',
            'name_es' => 'Clase Suelta',
            'slug' => 'drop-in-class',
            'price' => 15.00,
            'billing_cycle' => 'one-time',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Plan::create([
            'name_en' => 'Archived Promo',
            'name_es' => 'Promo Archivada',
            'slug' => 'archived-promo',
            'price' => 99.00,
            'billing_cycle' => 'one-time',
            'is_active' => false,
            'sort_order' => 3,
        ]);

        $response = $this->getJson('/api/plans/'.$targetPlan->slug);

        $response->assertOk()
            ->assertJsonPath('data.slug', 'group-training-membership')
            ->assertJsonPath('data.landing_hero_image', asset('storage/plans/group-hero.jpg'))
            ->assertJsonPath('data.faqs.0.question_en', 'Can I cancel?')
            ->assertJsonCount(1, 'other_plans')
            ->assertJsonPath('other_plans.0.slug', $otherActivePlan->slug);

        $this->getJson('/api/plans/non-existent-plan')->assertNotFound();
    }
}
