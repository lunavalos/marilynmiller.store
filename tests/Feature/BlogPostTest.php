<?php

namespace Tests\Feature;

use App\Filament\Resources\BlogPostResource\Pages\CreateBlogPost;
use App\Models\BlogPost;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BlogPostTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_public_and_private_blog_posts_with_seo(): void
    {
        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole($role);

        Livewire::actingAs($admin)
            ->test(CreateBlogPost::class)
            ->fillForm([
                'title_en' => 'High Protein Breakfast Bowl',
                'title_es' => 'Bowl de Desayuno Alto en Proteína',
                'slug' => 'high-protein-breakfast-bowl',
                'category' => 'recipes',
                'excerpt_en' => 'A quick 10-minute breakfast packed with 35g of protein.',
                'excerpt_es' => 'Un desayuno rápido de 10 minutos con 35g de proteína.',
                'content_en' => '<h2>Ingredients</h2><p>Oats, Greek yogurt, berries.</p>',
                'content_es' => '<h2>Ingredientes</h2><p>Avena, yogur griego, frutos rojos.</p>',
                'visibility' => 'public',
                'is_published' => true,
                'seo_title_en' => 'High Protein Breakfast Bowl | MillyFit',
                'seo_description_en' => 'Easy 35g protein breakfast recipe for busy moms.',
                'seo_keywords' => 'protein breakfast, healthy recipe',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = BlogPost::where('slug', 'high-protein-breakfast-bowl')->first();
        $this->assertNotNull($post);
        $this->assertSame($admin->id, $post->author_id);
        $this->assertSame('public', $post->visibility);
        $this->assertTrue($post->is_published);
        $this->assertNotNull($post->published_at);
        $this->assertSame('High Protein Breakfast Bowl | MillyFit', $post->seo_title_en);
    }

    public function test_public_blog_api_only_exposes_published_public_posts(): void
    {
        $publicPost = BlogPost::create([
            'slug' => 'public-recipe',
            'category' => 'recipes',
            'title_en' => 'Public Recipe',
            'excerpt_en' => 'Public summary',
            'content_en' => '<p>Public body</p>',
            'visibility' => 'public',
            'is_published' => true,
            'published_at' => now()->subHour(),
            'seo_title_en' => 'SEO Public Recipe',
            'seo_description_en' => 'SEO Meta Description',
        ]);

        BlogPost::create([
            'slug' => 'private-member-guide',
            'category' => 'nutrition',
            'title_en' => 'Private Guide',
            'content_en' => '<p>Members only content</p>',
            'visibility' => 'private',
            'is_published' => true,
            'published_at' => now()->subHour(),
        ]);

        BlogPost::create([
            'slug' => 'draft-post',
            'category' => 'fitness',
            'title_en' => 'Draft Post',
            'visibility' => 'public',
            'is_published' => false,
        ]);

        $indexResponse = $this->getJson('/api/blog');
        $indexResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $publicPost->slug)
            ->assertJsonPath('data.0.seo.title_en', 'SEO Public Recipe');

        $this->getJson('/api/blog/public-recipe')
            ->assertOk()
            ->assertJsonPath('data.content_en', '<p>Public body</p>');

        $this->getJson('/api/blog/private-member-guide')->assertNotFound();
        $this->getJson('/api/blog/draft-post')->assertNotFound();
    }

    public function test_active_member_can_view_private_posts_in_member_portal_and_plan_restrictions_apply(): void
    {
        $subscribedRole = Role::firstOrCreate(['name' => 'subscribed', 'guard_name' => 'web']);

        $basicPlan = Plan::create([
            'name_en' => 'Basic Plan',
            'name_es' => 'Plan Básico',
            'price' => 50,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $vipPlan = Plan::create([
            'name_en' => 'VIP Plan',
            'name_es' => 'Plan VIP',
            'price' => 150,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $member = User::factory()->create([
            'plan_id' => $basicPlan->id,
            'is_active' => true,
        ]);
        $member->assignRole($subscribedRole);

        $allMembersPost = BlogPost::create([
            'slug' => 'all-members-meal-plan',
            'category' => 'nutrition',
            'title_en' => 'All Members Meal Plan',
            'content_en' => '<p>Exclusive meal plan</p>',
            'visibility' => 'private',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        $vipOnlyPost = BlogPost::create([
            'slug' => 'vip-only-protocol',
            'category' => 'fitness',
            'title_en' => 'VIP Only Protocol',
            'content_en' => '<p>VIP secrets</p>',
            'visibility' => 'private',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);
        $vipOnlyPost->plans()->attach($vipPlan->id);

        $this->actingAs($member)
            ->get('/member/blog-posts')
            ->assertOk()
            ->assertSee('All Members Meal Plan')
            ->assertDontSee('VIP Only Protocol');

        $this->actingAs($member)
            ->get('/member/blog-posts/'.$allMembersPost->id)
            ->assertOk()
            ->assertSee('Exclusive meal plan');

        $this->actingAs($member)
            ->getJson('/api/subscriber/blog')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'all-members-meal-plan');
    }
}
