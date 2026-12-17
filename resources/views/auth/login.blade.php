@extends('layouts.app')

@php($copy = $copy ?? [])

@section('title', $copy['heading'] ?? 'Customer login')

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <div class="mx-auto max-w-md">
            <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">{{ $copy['eyebrow'] ?? 'Customers' }}</p>
            <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[40px]">{{ $copy['heading'] ?? 'Customer login' }}</h1>
            <p class="mt-3 text-[16px] font-light text-muted lg:text-[18px]">{{ $copy['intro'] ?? 'Sign in to see your trade pricing.' }}</p>

            @if (session('form_status'))
                <p class="mt-6 rounded-[8px] bg-brand-50 px-4 py-3 text-[15px] text-brand-800">{{ session('form_status') }}</p>
            @endif

            <form method="post" action="{{ route('login.store') }}" class="mt-8 space-y-4 rounded-[10px] border border-muted bg-white p-6 lg:p-8">
                @csrf
                <div>
                    <label class="mb-1 block text-[14px] font-medium" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                        class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-[14px] font-medium" for="password">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                        class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                    @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-[14px] text-ink">
                    <input type="checkbox" name="remember" value="1" class="rounded border-muted text-brand-600 focus:ring-brand-600">
                    Remember me
                </label>
                <button type="submit" class="flex h-12 w-full items-center justify-center rounded-[10px] bg-brand-600 text-[16px] font-medium text-white transition hover:bg-brand-700">
                    Sign in
                </button>
            </form>

            <p class="mt-4 text-center text-[15px]">
                <a href="{{ route('password.request') }}" class="font-medium text-brand-600 hover:underline">Forgot password?</a>
            </p>

            <p class="mt-6 text-center text-[15px] text-muted">
                Need an account?
                <a href="{{ route('register') }}" class="font-medium text-brand-600 hover:underline">Register</a>
            </p>
        </div>
    </section>
@endsection
