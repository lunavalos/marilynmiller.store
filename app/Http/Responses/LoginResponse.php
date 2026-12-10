<?php

namespace App\Http\Responses;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse as Responsable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LoginResponse implements Responsable
{
    public static function resolveTargetUrl(?Authenticatable $user): string
    {
        if (! $user instanceof User) {
            return Filament::getUrl();
        }

        $adminPanel = Filament::getPanel('admin');
        $memberPanel = Filament::getPanel('member');

        if ($user->hasAnyRole(['super_admin', 'admin']) && $user->canAccessPanel($adminPanel)) {
            return $adminPanel->getUrl();
        }

        if ($user->canAccessPanel($memberPanel)) {
            return $memberPanel->getUrl();
        }

        return Filament::getUrl();
    }

    public function toResponse($request): RedirectResponse|Redirector
    {
        $user = Filament::auth()->user();
        $targetUrl = self::resolveTargetUrl($user);

        $intended = session()->pull('url.intended');

        if (is_string($intended) && $user instanceof User && $this->canAccessIntendedUrl($user, $intended)) {
            return redirect()->to($intended);
        }

        return redirect()->to($targetUrl);
    }

    protected function canAccessIntendedUrl(User $user, string $intendedUrl): bool
    {
        $path = '/'.ltrim((string) parse_url($intendedUrl, PHP_URL_PATH), '/');

        $adminPath = '/'.trim(Filament::getPanel('admin')->getPath(), '/');
        $memberPath = '/'.trim(Filament::getPanel('member')->getPath(), '/');

        if ($path === $adminPath || str_starts_with($path, $adminPath.'/')) {
            return $user->canAccessPanel(Filament::getPanel('admin'));
        }

        if ($path === $memberPath || str_starts_with($path, $memberPath.'/')) {
            return $user->canAccessPanel(Filament::getPanel('member'));
        }

        return false;
    }
}
