<?php

namespace App\Http\Responses\Filament;

use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\RedirectResponse;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse
    {
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && str_contains($intended, '/admin')) {
            return redirect()->to($intended);
        }

        return redirect()->to(Filament::getUrl());
    }
}
