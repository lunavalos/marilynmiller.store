<?php

namespace App\Filament\Member\Pages;

use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;

class MemberDashboard extends BaseDashboard
{
    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if ($user && $user->hasRole('subscribed') && ! $user->hasAnyRole(['super_admin', 'admin']) && ! $user->is_active) {
            return false;
        }

        return parent::shouldRegisterNavigation();
    }

    public function mount(): void
    {
        $user = auth()->user();

        if ($user && $user->hasRole('subscribed') && ! $user->hasAnyRole(['super_admin', 'admin']) && ! $user->is_active) {
            Filament::getCurrentPanel()?->navigation(false);
        }
    }
}
