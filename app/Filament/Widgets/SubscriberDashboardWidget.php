<?php

namespace App\Filament\Widgets;

use App\Models\BlogPost;
use App\Models\Course;
use App\Models\LiveEvent;
use App\Models\Plan;
use App\Models\Session;
use App\Models\Video;
use Filament\Widgets\Widget;

class SubscriberDashboardWidget extends Widget
{
    protected static string $view = 'filament.widgets.subscriber-dashboard-widget';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user && $user->hasRole('subscribed') && ! $user->hasAnyRole(['super_admin', 'admin']);
    }

    public function selectAndPayPlan(int $planId)
    {
        $user = auth()->user();
        $plan = Plan::where('is_active', true)->findOrFail($planId);

        $user->update([
            'plan_id' => $plan->id,
        ]);

        if (! empty($plan->stripe_payment_link)) {
            $paymentLink = $plan->stripe_payment_link;
            $separator = parse_url($paymentLink, PHP_URL_QUERY) ? '&' : '?';
            $checkoutUrl = $paymentLink.$separator.'client_reference_id='.$user->id.'&prefilled_email='.urlencode($user->email);

            return redirect()->away($checkoutUrl);
        }

        return redirect()->to(url('/api/simulate-payment/'.$user->id));
    }

    protected function getViewData(): array
    {
        $user = auth()->user()->load('plan');

        if (! $user->is_active) {
            return [
                'user' => $user,
                'plan' => $user->plan,
                'availablePlans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
                'courses' => collect(),
                'videos' => collect(),
                'liveEvents' => collect(),
                'sessions' => collect(),
                'blogPosts' => collect(),
            ];
        }

        $planId = $user->plan_id;

        $courses = Course::where('is_published', true)
            ->where(function ($q) use ($planId) {
                $q->whereDoesntHave('plans');
                if ($planId) {
                    $q->orWhereHas('plans', fn ($p) => $p->where('plans.id', $planId));
                }
            })
            ->withCount('modules')
            ->latest()
            ->take(6)
            ->get();

        $videos = Video::where('is_published', true)
            ->where(function ($q) use ($planId) {
                $q->whereDoesntHave('plans');
                if ($planId) {
                    $q->orWhereHas('plans', fn ($p) => $p->where('plans.id', $planId));
                }
            })
            ->latest()
            ->take(6)
            ->get();

        $liveEvents = LiveEvent::where('is_published', true)
            ->where(function ($q) use ($planId) {
                $q->whereDoesntHave('plans');
                if ($planId) {
                    $q->orWhereHas('plans', fn ($p) => $p->where('plans.id', $planId));
                }
            })
            ->orderBy('start_time', 'asc')
            ->take(4)
            ->get();

        $sessions = Session::where(function ($q) use ($planId) {
            $q->whereDoesntHave('plans');
            if ($planId) {
                $q->orWhereHas('plans', fn ($p) => $p->where('plans.id', $planId));
            }
        })
            ->with('service')
            ->orderBy('start_time', 'asc')
            ->take(4)
            ->get();

        $blogPosts = BlogPost::accessibleByMember($planId)
            ->with('author')
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->take(6)
            ->get();

        return [
            'user' => $user,
            'plan' => $user->plan,
            'availablePlans' => collect(),
            'courses' => $courses,
            'videos' => $videos,
            'liveEvents' => $liveEvents,
            'sessions' => $sessions,
            'blogPosts' => $blogPosts,
        ];
    }
}
