@extends('layouts.app')

@section('title', __('ui.login_title').' | '.__('ui.brand'))

@section('content')
    <section class="w-full max-w-md rounded-3xl border border-[#827847]/60 bg-[#101b2a] p-6 shadow-2xl shadow-black/30 sm:p-9" aria-labelledby="login-heading">
        <header class="mb-8 text-center">
            <a class="mb-3 inline-flex size-12 items-center justify-center rounded-2xl bg-[#d4b85c] text-xl font-bold text-[#111827]" href="{{ route('home') }}" aria-label="{{ __('ui.brand') }}">
                {{ __('ui.brand') }}
            </a>
            <h1 id="login-heading" class="text-2xl font-bold text-white">{{ __('ui.login_title') }}</h1>
            <p class="mt-2 text-sm text-slate-400">{{ __('ui.login_description') }}</p>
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
                <label for="email" class="mb-2 block text-sm font-semibold text-slate-200">
                    {{ __('ui.email') }} <span class="text-red-400" aria-hidden="true">*</span>
                </label>
                <input id="email" name="email" type="email" dir="ltr" value="{{ old('email') }}" required autocomplete="email"
                    @class(['field-control w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('email')])
                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                    @if ($errors->has('email')) aria-describedby="email-error" @endif>
                @error('email')
                    <p id="email-error" class="mt-2 text-sm text-red-300" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-semibold text-slate-200">
                    {{ __('ui.password') }} <span class="text-red-400" aria-hidden="true">*</span>
                </label>
                <div class="relative">
                    <input id="password" name="password" type="password" dir="ltr" required autocomplete="current-password"
                        @class(['field-control w-full rounded-xl px-4 py-3 pl-12', 'border-red-400' => $errors->has('password')])
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        @if ($errors->has('password')) aria-describedby="password-error" @endif>
                    <button type="button" data-password-toggle="password"
                        data-show-label="{{ __('ui.show_password') }}" data-hide-label="{{ __('ui.hide_password') }}"
                        aria-label="{{ __('ui.show_password') }}" aria-pressed="false"
                        class="absolute inset-y-0 left-0 flex items-center px-4 text-slate-400 hover:text-[#e3c96f] focus-visible:outline-2 focus-visible:outline-[#d4b85c]">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" />
                            <circle cx="12" cy="12" r="2.5" />
                        </svg>
                        <span class="sr-only" data-password-toggle-label>{{ __('ui.show_password') }}</span>
                    </button>
                </div>
                @error('password')
                    <p id="password-error" class="mt-2 text-sm text-red-300" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <label for="remember" class="flex cursor-pointer items-center gap-3 text-sm text-slate-300">
                <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))
                    class="size-4 rounded border-slate-500 bg-[#0b1422] accent-[#d4b85c] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                {{ __('ui.remember_me') }}
            </label>

            <button type="submit" class="w-full rounded-xl bg-[#d4b85c] px-5 py-3.5 font-bold text-[#151a20] shadow-lg shadow-[#d4b85c]/10 transition hover:bg-[#e1c96e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f2d779]">
                {{ __('ui.login') }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-400">
            {{ __('ui.no_account') }}
            <a href="{{ route('register') }}" class="font-semibold text-[#e3c96f] underline-offset-4 hover:underline focus-visible:rounded focus-visible:outline-2 focus-visible:outline-[#d4b85c]">
                {{ __('ui.create_account') }}
            </a>
        </p>
    </section>
@endsection
