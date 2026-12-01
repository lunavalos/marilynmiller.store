<?php

namespace Tests\Feature;

use App\Filament\Pages\MyStoryContent;
use App\Models\User;
use App\Models\WebsiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MyStoryContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_my_story_content_and_api_returns_it(): void
    {
        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole($role);

        Livewire::actingAs($admin)
            ->test(MyStoryContent::class)
            ->fillForm([
                'eyebrow' => 'My Journey',
                'eyebrow_es' => 'Mi Camino',
                'title' => "Hi, I'm Marilyn",
                'title_es' => 'Hola, soy Marilyn',
                'title_accent' => '— and I get it.',
                'title_accent_es' => '— y yo lo entiendo.',
                'badge_label' => 'FOUNDER OF MILLYFIT',
                'badge_label_es' => 'FUNDADORA DE MILLYFIT',
                'badge_name' => 'Marilyn Miller',
                'badge_name_es' => 'Marilyn Miller',
                'p1' => 'English paragraph 1',
                'p1_es' => 'Párrafo 1 en español',
                'p2' => 'English paragraph 2',
                'p2_es' => 'Párrafo 2 en español',
                'p3' => 'English paragraph 3',
                'p3_es' => 'Párrafo 3 en español',
                'quote' => 'Custom quote EN',
                'quote_es' => 'Cita personalizada ES',
                'p4' => 'English paragraph 4',
                'p4_es' => 'Párrafo 4 en español',
                'btn' => 'Start Today',
                'btn_es' => 'Empieza Hoy',
            ])
            ->call('submit')
            ->assertHasNoFormErrors();

        $content = WebsiteContent::first();
        $this->assertNotNull($content);
        $this->assertSame('My Journey', $content->about['eyebrow']);
        $this->assertSame('Párrafo 1 en español', $content->about['p1_es']);

        $response = $this->getJson('/api/content');
        $response->assertOk()
            ->assertJsonPath('about.eyebrow', 'My Journey')
            ->assertJsonPath('about.eyebrow_es', 'Mi Camino')
            ->assertJsonPath('about.title_accent', '— and I get it.')
            ->assertJsonPath('about.title_accent_es', '— y yo lo entiendo.')
            ->assertJsonPath('about.quote_es', 'Cita personalizada ES');
    }

    public function test_api_returns_full_storage_url_for_about_image(): void
    {
        WebsiteContent::create([
            'about' => [
                'eyebrow' => 'My Story',
                'image' => 'about/profile.jpg',
            ],
        ]);

        $response = $this->getJson('/api/content');

        $response->assertOk()
            ->assertJsonPath('about.image', asset('storage/about/profile.jpg'));
    }

    public function test_subscriber_cannot_access_my_story_content_page(): void
    {
        $role = Role::firstOrCreate(['name' => 'subscribed', 'guard_name' => 'web']);
        $member = User::factory()->create(['is_active' => true]);
        $member->assignRole($role);

        $this->actingAs($member);
        $this->assertFalse(MyStoryContent::canAccess());
    }
}
