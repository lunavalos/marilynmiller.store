<?php

namespace Tests\Feature;

use App\Filament\Resources\BeforeAfterResource\Pages\CreateBeforeAfter;
use App\Models\BeforeAfter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BeforeAfterTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_before_after_record(): void
    {
        Storage::fake('public');

        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole($role);

        Livewire::actingAs($admin)
            ->test(CreateBeforeAfter::class)
            ->fillForm([
                'title_en' => 'Maria G. — 12 Weeks',
                'title_es' => 'María G. — 12 Semanas',
                'description_en' => 'Lost 15 lbs and built real strength.',
                'description_es' => 'Bajó 15 lbs y ganó fuerza real.',
                'before_image' => UploadedFile::fake()->image('before.jpg', 600, 800),
                'after_image' => UploadedFile::fake()->image('after.jpg', 600, 800),
                'is_active' => true,
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $record = BeforeAfter::first();
        $this->assertNotNull($record);
        $this->assertSame('Maria G. — 12 Weeks', $record->title_en);
        $this->assertTrue($record->is_active);
    }

    public function test_content_api_returns_only_active_ordered_before_afters_with_full_urls(): void
    {
        BeforeAfter::create([
            'title_en' => 'Second Item',
            'title_es' => 'Segundo',
            'description_en' => 'Desc 2',
            'before_image' => 'before-after/b2.jpg',
            'after_image' => 'before-after/a2.jpg',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        BeforeAfter::create([
            'title_en' => 'First Item',
            'title_es' => 'Primero',
            'description_en' => 'Desc 1',
            'before_image' => 'before-after/b1.jpg',
            'after_image' => 'before-after/a1.jpg',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        BeforeAfter::create([
            'title_en' => 'Hidden Item',
            'before_image' => 'before-after/b3.jpg',
            'after_image' => 'before-after/a3.jpg',
            'is_active' => false,
            'sort_order' => 0,
        ]);

        $response = $this->getJson('/api/content');

        $response->assertOk()
            ->assertJsonCount(2, 'before_afters')
            ->assertJsonPath('before_afters.0.title_en', 'First Item')
            ->assertJsonPath('before_afters.0.before_image', asset('storage/before-after/b1.jpg'))
            ->assertJsonPath('before_afters.0.after_image', asset('storage/before-after/a1.jpg'))
            ->assertJsonPath('before_afters.1.title_en', 'Second Item');
    }
}
