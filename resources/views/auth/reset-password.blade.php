@extends('layouts.app')

@section('title', 'Reset password')

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <div class="mx-auto max-w-md">
            <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">Customers</p>
            <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[40px]">Reset password</h1>

            <form method="post" action="{{ route('password.update') }}" class="mt-8 space-y-4 rounded-[10px] border border-muted bg-white p-6 lg:p-8">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label class="mb-1 block text-[14px] font-medium" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username"
                        class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-[14px] font-medium" for="password">New password</label>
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
                    Reset password
                </button>
            </form>
        </div>
    </section>
@endsection
