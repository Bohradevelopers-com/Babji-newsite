@extends('layouts.app')

@section('title', 'Edit profile')

@section('content')
    <section class="container-site pb-[56px] pt-[40px] lg:pb-[100px] lg:pt-[64px]">
        <p class="text-[14px] font-medium uppercase tracking-wide text-brand-600">Account</p>
        <h1 class="mt-2 text-[32px] font-medium text-ink lg:text-[40px]">Edit profile</h1>

        <div class="mt-10 flex flex-col gap-8 lg:flex-row lg:gap-12">
            @include('account._nav')

            <div class="min-w-0 flex-1">
                <form method="post" action="{{ route('account.update') }}" class="max-w-xl space-y-4 rounded-[10px] border border-muted bg-white p-6 lg:p-8">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-[14px] font-medium" for="name">Name</label>
                        <input id="name" name="name" value="{{ old('name', $customer->name) }}" required class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[14px] font-medium" for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $customer->email) }}" required class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-[14px] font-medium" for="phone">Phone</label>
                            <input id="phone" name="phone" value="{{ old('phone', $customer->phone) }}" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                            @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-[14px] font-medium" for="company">Company</label>
                            <input id="company" name="company" value="{{ old('company', $customer->company) }}" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                            @error('company') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="border-t border-muted/40 pt-4">
                        <p class="mb-3 text-[14px] text-muted">To change email or password, enter your current password. Leave the new password blank to keep the current one.</p>
                        <div class="space-y-4">
                            <div>
                                <label class="mb-1 block text-[14px] font-medium" for="current_password">Current password</label>
                                <input id="current_password" type="password" name="current_password" autocomplete="current-password" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                                @error('current_password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-[14px] font-medium" for="password">New password</label>
                                <input id="password" type="password" name="password" autocomplete="new-password" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-[14px] font-medium" for="password_confirmation">Confirm password</label>
                                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="h-12 w-full rounded-[10px] border border-muted px-4 focus:border-brand-600 focus:outline-none">
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-3 pt-2">
                        <button type="submit" class="inline-flex h-12 items-center rounded-[10px] bg-brand-600 px-6 text-[16px] font-medium text-white transition hover:bg-brand-700">Save changes</button>
                        <a href="{{ route('account.show') }}" class="inline-flex h-12 items-center rounded-[10px] border border-muted px-6 text-[16px] font-medium text-ink transition hover:border-brand-600 hover:text-brand-600">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
