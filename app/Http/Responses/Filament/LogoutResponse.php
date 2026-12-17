<?php

namespace App\Http\Responses\Filament;

use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // Keep the customer storefront session when staff sign out of admin.
        $request->session()->forget('password_hash_web');
        $request->session()->regenerateToken();

        return redirect()->to(Filament::getLoginUrl());
    }
}
