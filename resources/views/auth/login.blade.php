@extends('layouts.app')

@section('title', __('ui.login_title').' | '.__('ui.brand'))

@section('content')
    <section class="w-full max-w-md rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] p-6 shadow-2xl shadow-[var(--page-shadow)] sm:p-9" aria-labelledby="login-heading">
        <header class="mb-8 text-center">
            <a class="mb-3 inline-flex size-12 items-center justify-center overflow-hidden rounded-2xl bg-[var(--page-accent)] text-xl font-bold text-[var(--page-accent-contrast)]" href="https://qaideg.com" target="_blank" rel="noopener noreferrer" aria-label="{{ __('ui.brand') }}">
                <x-brand-mark :image-url="$siteLogoUrl" />
            </a>
            <h1 id="login-heading" class="text-2xl font-bold text-[var(--page-text)]">{{ __('ui.login_title') }}</h1>
            <p class="mt-2 text-sm text-[var(--page-text-muted)]">{{ __('ui.login_description') }}</p>
        </header>

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="client_screen" data-client-signal="screen">
            <input type="hidden" name="client_timezone" data-client-signal="timezone">
            <input type="hidden" name="client_language" data-client-signal="language">
            <input type="hidden" name="client_cores" data-client-signal="cores">
            <input type="hidden" name="client_memory" data-client-signal="memory">
            <input type="hidden" name="client_platform" data-client-signal="platform">

            <div>
                <label for="email" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">
                    {{ __('ui.email') }} <span class="text-[var(--page-danger)]" aria-hidden="true">*</span>
                </label>
                <input id="email" name="email" type="email" dir="ltr" value="{{ old('email') }}" required autocomplete="email"
                    @class(['field-control w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('email')])
                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                    @if ($errors->has('email')) aria-describedby="email-error" @endif>
                @error('email')
                    <p id="email-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">
                    {{ __('ui.password') }} <span class="text-[var(--page-danger)]" aria-hidden="true">*</span>
                </label>
                <div class="relative">
                    <input id="password" name="password" type="password" dir="ltr" required autocomplete="current-password"
                        @class(['field-control w-full rounded-xl px-4 py-3 pl-12', 'border-red-400' => $errors->has('password')])
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        @if ($errors->has('password')) aria-describedby="password-error" @endif>
                    <button type="button" data-password-toggle="password"
                        data-show-label="{{ __('ui.show_password') }}" data-hide-label="{{ __('ui.hide_password') }}"
                        aria-label="{{ __('ui.show_password') }}" aria-pressed="false"
                        class="absolute inset-y-0 left-0 flex items-center px-4 text-[var(--page-text-muted)] hover:text-[var(--page-accent)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" />
                            <circle cx="12" cy="12" r="2.5" />
                        </svg>
                        <span class="sr-only" data-password-toggle-label>{{ __('ui.show_password') }}</span>
                    </button>
                </div>
                @error('password')
                    <p id="password-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <label for="remember" class="flex cursor-pointer items-center gap-3 text-sm text-[var(--page-text)]">
                <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))
                    class="size-4 rounded border-[var(--page-border)] bg-[var(--page-surface-elevated)] accent-[var(--page-accent)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                {{ __('ui.remember_me') }}
            </label>

            <button type="submit" class="w-full rounded-xl bg-[var(--page-accent)] px-5 py-3.5 font-bold text-[var(--page-accent-contrast)] shadow-lg shadow-[var(--page-shadow)] transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                {{ __('ui.login') }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-[var(--page-text-muted)]">
            {{ __('ui.no_account') }}
            <a href="{{ route('register') }}" class="font-semibold text-[var(--page-accent)] underline-offset-4 hover:underline focus-visible:rounded focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]">
                {{ __('ui.create_account') }}
            </a>
        </p>
    </section>
@endsection
