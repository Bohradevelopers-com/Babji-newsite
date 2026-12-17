<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\SiteContent;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    public function showLogin()
    {
        $site = SiteContent::get();

        return view('auth.login', [
            'site' => $site,
            'copy' => $site['login'] ?? [],
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::guard('customer')->attempt([
            ...$credentials,
            'is_active' => true,
        ], $remember)) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match an active customer account.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('account.show'));
    }

    public function showRegister()
    {
        $site = SiteContent::get();

        return view('auth.register', [
            'site' => $site,
            'copy' => $site['register'] ?? [],
        ]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:customers,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $customer = Customer::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'company' => $data['company'] ?? null,
            'password' => $data['password'],
            'segment' => Customer::SEGMENT_B2C,
            'is_active' => true,
        ]);

        event(new Registered($customer));

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        $customer->sendEmailVerificationNotification();

        return redirect()->route('verification.notice')
            ->with('form_status', 'Welcome — please verify your email to unlock order history.');
    }

    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();

        // Keep the admin session intact when both guards share one cookie jar.
        $request->session()->forget('password_hash_customer');
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
