@extends('layouts.app')

@section('title', 'Verify email')

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <div class="mx-auto max-w-md">
            <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">Account</p>
            <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[40px]">Verify your email</h1>
            <p class="mt-3 text-[16px] font-light text-muted lg:text-[18px]">We sent a verification link to your inbox. Open it to unlock order history and account features.</p>

            @if (session('form_status'))
                <p class="mt-6 rounded-[8px] bg-brand-50 px-4 py-3 text-[15px] text-brand-800">{{ session('form_status') }}</p>
            @endif

            <form method="post" action="{{ route('verification.send') }}" class="mt-8">
                @csrf
                <button type="submit" class="flex h-12 w-full items-center justify-center rounded-[10px] bg-brand-600 text-[16px] font-medium text-white transition hover:bg-brand-700">
                    Resend verification email
                </button>
            </form>
        </div>
    </section>
@endsection
