<?php

namespace App\Filament\Widgets;

use App\Models\Booking;
use App\Models\User;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected static ?string $heading = 'Revenue Forecast (Past & Projected)';

    protected static ?int $sort = 3;

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    protected function getData(): array
    {
        $labels = [];
        $data = [];

        // Calculate for: 3 months ago, 2 months ago, 1 month ago, current, +1, +2, +3
        for ($i = -3; $i <= 3; $i++) {
            $targetDate = now()->copy()->startOfMonth()->addMonths($i);
            $monthEnd = $targetDate->copy()->endOfMonth();

            $labels[] = $targetDate->format('M Y');

            $activeUsersInMonth = User::with('plan')
                ->role('subscribed')
                ->whereNotNull('plan_id')
                ->where('is_active', true)
                ->where('created_at', '<=', $monthEnd)
                ->get();

            $mrr = 0.0;
            $oneTimePlansRevenue = 0.0;

            foreach ($activeUsersInMonth as $user) {
                if (! $user->plan) {
                    continue;
                }

                $price = (float) $user->plan->price;

                if ($user->plan->billing_cycle === 'monthly') {
                    $mrr += $price;
                } elseif ($user->plan->billing_cycle === 'every_4_weeks') {
                    $mrr += ($price * 13) / 12;
                } elseif ($user->plan->billing_cycle === 'annual') {
                    $mrr += $price / 12;
                } elseif ($user->plan->billing_cycle === 'one-time' && $i <= 0) {
                    if ($user->created_at && $user->created_at->isSameMonth($targetDate)) {
                        $oneTimePlansRevenue += $price;
                    }
                }
            }

            // Calculate Drop-in Bookings for that month (only for past and current months)
            $bookingsRevenue = 0.0;
            if ($i <= 0) {
                $bookingsRevenue = (float) Booking::whereIn('status', ['paid', 'attended'])
                    ->whereMonth('created_at', $targetDate->month)
                    ->whereYear('created_at', $targetDate->year)
                    ->sum('amount_paid');
            }

            $data[] = round($mrr + $oneTimePlansRevenue + $bookingsRevenue, 2);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Revenue (USD)',
                    'data' => $data,
                    'backgroundColor' => '#10b981',
                    'borderColor' => '#10b981',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
