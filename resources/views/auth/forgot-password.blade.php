@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <div class="mx-auto max-w-md">
            <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">Customers</p>
            <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[40px]">Forgot password</h1>
            <p class="mt-3 text-[16px] font-light text-muted lg:text-[18px]">Enter your account email and we will send a reset link.</p>

            @if (session('form_status'))
                <p class="mt-6 rounded-[8px] bg-brand-50 px-4 py-3 text-[15px] text-brand-800">{{ session('form_status') }}</p>
            @endif

            <form method="post" action="{{ route('password.email') }}" class="mt-8 space-y-4 rounded-[10px] border border-muted bg-white p-6 lg:p-8">
                @csrf
                <div>
                    <label class="mb-1 block text-[14px] font-medium" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                        class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="flex h-12 w-full items-center justify-center rounded-[10px] bg-brand-600 text-[16px] font-medium text-white transition hover:bg-brand-700">
                    Send reset link
                </button>
            </form>

            <p class="mt-6 text-center text-[15px] text-muted">
                <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:underline">Back to login</a>
            </p>
        </div>
    </section>
@endsection
