@extends('layouts.app')

@php($copy = $copy ?? [])

@section('title', $copy['heading'] ?? 'Create account')

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <div class="mx-auto max-w-md">
            <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">{{ $copy['eyebrow'] ?? 'Customers' }}</p>
            <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[40px]">{{ $copy['heading'] ?? 'Create account' }}</h1>
            <p class="mt-3 text-[16px] font-light text-muted lg:text-[18px]">{{ $copy['intro'] ?? 'Register for a customer account. New accounts start on B2C pricing; Wholesale / B2B is set by Babji.' }}</p>

            <form method="post" action="{{ route('register.store') }}" class="mt-8 space-y-4 rounded-[10px] border border-muted bg-white p-6 lg:p-8">
                @csrf
                <div>
                    <label class="mb-1 block text-[14px] font-medium" for="name">Name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name"
                        class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-[14px] font-medium" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                        class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-[14px] font-medium" for="phone">Phone</label>
                        <input id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel"
                            class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                        @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[14px] font-medium" for="company">Company</label>
                        <input id="company" name="company" value="{{ old('company') }}" autocomplete="organization"
                            class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                        @error('company') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-[14px] font-medium" for="password">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password"
                        class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                    @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-[14px] font-medium" for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                        class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                </div>
                <button type="submit" class="flex h-12 w-full items-center justify-center rounded-[10px] bg-brand-600 text-[16px] font-medium text-white transition hover:bg-brand-700">
                    Create account
                </button>
            </form>

            <p class="mt-6 text-center text-[15px] text-muted">
                Already registered?
                <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:underline">Sign in</a>
                · Need Wholesale / B2B?
                <a href="{{ route('trade-accounts') }}" class="font-medium text-brand-600 hover:underline">Trade account</a>
            </p>
        </div>
    </section>
@endsection
