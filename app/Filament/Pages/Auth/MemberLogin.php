<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Hash;

class MemberLogin extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $email = $data['email'] ?? '';
        $rawPassword = (string) ($data['password'] ?? '');
        $sanitizedPassword = trim($rawPassword, " \t\n\r\0\x0B()");
        $wrappedPassword = '('.$sanitizedPassword.')';
        $remember = (bool) ($data['remember'] ?? false);

        $authenticated = Filament::auth()->attempt([
            'email' => $email,
            'password' => $rawPassword,
        ], $remember);

        if (! $authenticated && $sanitizedPassword !== $rawPassword) {
            $authenticated = Filament::auth()->attempt([
                'email' => $email,
                'password' => $sanitizedPassword,
            ], $remember);
        }

        if (! $authenticated && $sanitizedPassword !== '') {
            $user = User::where('email', $email)->first();
            if ($user && Hash::check($wrappedPassword, $user->password)) {
                $user->password = Hash::make($sanitizedPassword);
                $user->save();

                $authenticated = Filament::auth()->attempt([
                    'email' => $email,
                    'password' => $sanitizedPassword,
                ], $remember);
            }
        }

        if (! $authenticated) {
            $this->throwFailureValidationException();
        }

        $user = Filament::auth()->user();

        if (
            ($user instanceof FilamentUser) &&
            (! $user->canAccessPanel(Filament::getCurrentPanel()))
        ) {
            Filament::auth()->logout();

            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }
}
