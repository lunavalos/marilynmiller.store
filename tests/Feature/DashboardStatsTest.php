<?php

namespace Tests\Feature;

use App\Filament\Widgets\DashboardStats;
use App\Filament\Widgets\RevenueChart;
use App\Filament\Widgets\SubscriptionsByPlanChart;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_stats_and_revenue_chart_include_one_time_and_recurring_plans(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $subscribedRole = Role::firstOrCreate(['name' => 'subscribed', 'guard_name' => 'web']);

        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole($adminRole);

        $oneTimePlan = Plan::create([
            'name_en' => 'Black Friday 8-Class Pack',
            'name_es' => 'Paquete Black Friday 8 Clases',
            'price' => 100.00,
            'billing_cycle' => 'one-time',
            'is_active' => false,
        ]);

        $recurringPlan = Plan::create([
            'name_en' => 'Group Training Membership',
            'name_es' => 'Membresía Grupal',
            'price' => 120.00,
            'billing_cycle' => 'every_4_weeks',
            'is_active' => true,
        ]);

        // 2 users bought one-time pack last month
        foreach (range(1, 2) as $i) {
            $member = User::factory()->create([
                'plan_id' => $oneTimePlan->id,
                'is_active' => true,
                'created_at' => now()->subMonth(),
            ]);
            $member->assignRole($subscribedRole);
        }

        // 1 user bought one-time pack this month
        $thisMonthPackMember = User::factory()->create([
            'plan_id' => $oneTimePlan->id,
            'is_active' => true,
            'created_at' => now(),
        ]);
        $thisMonthPackMember->assignRole($subscribedRole);

        // 1 user on every_4_weeks ($120 * 13 / 12 = $130.00/mo)
        $recurringMember = User::factory()->create([
            'plan_id' => $recurringPlan->id,
            'is_active' => true,
            'created_at' => now(),
        ]);
        $recurringMember->assignRole($subscribedRole);

        Livewire::actingAs($admin)
            ->test(DashboardStats::class)
            ->assertSee('4') // Active subscriptions
            ->assertSee('$230.00') // Current month: $130 MRR + $100 one-time this month
            ->assertSee('$300.00') // All-time one-time pack sales (3 x $100)
            ->assertSee('$130.00'); // Projected next month (MRR only)

        $chart = new class extends RevenueChart
        {
            public function exposedData(): array
            {
                return $this->getData();
            }
        };

        $chartData = $chart->exposedData()['datasets'][0]['data'];
        // Index 2 = 1 month ago (2 x $100 = 200)
        // Index 3 = current month ($130 MRR + $100 = 230)
        // Index 4 = next month ($130 MRR projected)
        $this->assertSame(200.0, (float) $chartData[2]);
        $this->assertSame(230.0, (float) $chartData[3]);
        $this->assertSame(130.0, (float) $chartData[4]);

        $planChart = new class extends SubscriptionsByPlanChart
        {
            public function exposedData(): array
            {
                return $this->getData();
            }
        };

        $planChartData = $planChart->exposedData();
        $this->assertSame(['Black Friday 8-Class Pack', 'Group Training Membership'], $planChartData['labels']);
        $this->assertSame([3, 1], $planChartData['datasets'][0]['data']);
    }
}
