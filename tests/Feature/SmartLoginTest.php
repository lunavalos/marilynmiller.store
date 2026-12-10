<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\MemberLogin;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SmartLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'subscribed', 'guard_name' => 'web']);
    }

    public function test_root_redirects_guest_to_login_and_authenticated_users_to_their_panel(): void
    {
        $this->get('/')->assertRedirect('/admin/login');

        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect(url('/admin'));

        $member = User::factory()->create(['is_active' => true]);
        $member->assignRole('subscribed');

        $this->actingAs($member)
            ->get('/')
            ->assertRedirect(url('/member'));
    }

    public function test_subscriber_logging_in_at_admin_login_is_redirected_to_member_panel(): void
    {
        $member = User::factory()->create([
            'email' => 'member@example.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $member->assignRole('subscribed');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        session()->put('url.intended', url('/admin'));

        Livewire::test(MemberLogin::class)
            ->fillForm([
                'email' => 'member@example.com',
                'password' => 'password123',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(url('/member'));

        $this->assertAuthenticatedAs($member);
    }

    public function test_active_admin_logging_in_at_admin_or_member_login_is_redirected_to_admin_panel(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $admin->assignRole('admin');

        Filament::setCurrentPanel(Filament::getPanel('member'));

        Livewire::test(MemberLogin::class)
            ->fillForm([
                'email' => 'admin@example.com',
                'password' => 'password123',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(url('/admin'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_inactive_admin_cannot_bypass_admin_check_via_smart_login(): void
    {
        $inactiveAdmin = User::factory()->create([
            'email' => 'inactive-admin@example.com',
            'password' => Hash::make('password123'),
            'is_active' => false,
        ]);
        $inactiveAdmin->assignRole('admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(MemberLogin::class)
            ->fillForm([
                'email' => 'inactive-admin@example.com',
                'password' => 'password123',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_subscriber_honors_member_intended_url_after_login(): void
    {
        $member = User::factory()->create([
            'email' => 'member2@example.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $member->assignRole('subscribed');

        Filament::setCurrentPanel(Filament::getPanel('member'));
        $intended = url('/member/sessions-calendar');
        session()->put('url.intended', $intended);

        Livewire::test(MemberLogin::class)
            ->fillForm([
                'email' => 'member2@example.com',
                'password' => 'password123',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect($intended);
    }
}
