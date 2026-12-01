<?php

namespace App\Filament\Widgets;

use App\Models\Booking;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardStats extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    protected function getStats(): array
    {
        // 1. Get all active subscribers
        $activeUsers = User::with('plan')
            ->role('subscribed')
            ->where('is_active', true)
            ->get();

        // 2. Calculate Monthly Recurring Revenue (MRR) and One-Time Plan Sales
        $mrr = 0.0;
        $currentMonthOneTimePlans = 0.0;
        $totalOneTimePlans = 0.0;

        foreach ($activeUsers as $user) {
            if (! $user->plan) {
                continue;
            }

            $price = (float) $user->plan->price;

            if ($user->plan->billing_cycle === 'monthly') {
                $mrr += $price;
            } elseif ($user->plan->billing_cycle === 'every_4_weeks') {
                $mrr += ($price * 13) / 12; // 13 cycles of 4 weeks per year / 12 months
            } elseif ($user->plan->billing_cycle === 'annual') {
                $mrr += $price / 12;
            } elseif ($user->plan->billing_cycle === 'one-time') {
                $totalOneTimePlans += $price;

                if ($user->created_at && $user->created_at->isSameMonth(now())) {
                    $currentMonthOneTimePlans += $price;
                }
            }
        }

        // 3. Calculate this month's one-time bookings (Drop-ins)
        $currentMonthBookings = (float) Booking::whereIn('status', ['paid', 'attended'])
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount_paid');

        $currentMonthRevenue = $mrr + $currentMonthOneTimePlans + $currentMonthBookings;
        $nextMonthProjected = $mrr; // Baseline projected recurring revenue

        return [
            Stat::make('Active Subscriptions', $activeUsers->count())
                ->description('Total active members')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success'),

            Stat::make('Current Month Revenue', '$'.number_format($currentMonthRevenue, 2))
                ->description('MRR + One-time plans & drop-ins')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary'),

            Stat::make('One-Time & Pack Sales', '$'.number_format($totalOneTimePlans, 2))
                ->description('Active one-time plans (all time)')
                ->descriptionIcon('heroicon-m-ticket')
                ->color('info'),

            Stat::make('Projected Next Month', '$'.number_format($nextMonthProjected, 2))
                ->description('Guaranteed recurring MRR')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
        ];
    }
}
