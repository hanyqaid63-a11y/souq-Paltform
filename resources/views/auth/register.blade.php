@extends('layouts.app')

@section('title', __('ui.register_title').' | '.__('ui.brand'))

@section('content')
    <section class="w-full max-w-2xl rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] p-6 shadow-2xl shadow-[var(--page-shadow)] sm:p-10" aria-labelledby="register-heading">
        <header class="mb-8 text-center">
            <a class="mb-3 inline-flex size-12 items-center justify-center overflow-hidden rounded-2xl bg-[var(--page-accent)] text-xl font-bold text-[var(--page-accent-contrast)]" href="https://qaideg.com" target="_blank" rel="noopener noreferrer" aria-label="{{ __('ui.brand') }}">
                <x-brand-mark :image-url="$siteLogoUrl" />
            </a>
            <h1 id="register-heading" class="text-2xl font-bold text-[var(--page-text)] sm:text-3xl">{{ __('ui.register_title') }}</h1>
            <p class="mt-2 text-sm text-[var(--page-text-muted)]">{{ __('ui.register_description') }}</p>
        </header>

        @if ($legalPagesAvailable)
        <form method="POST" action="{{ route('register') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="client_screen" data-client-signal="screen">
            <input type="hidden" name="client_timezone" data-client-signal="timezone">
            <input type="hidden" name="client_language" data-client-signal="language">
            <input type="hidden" name="client_cores" data-client-signal="cores">
            <input type="hidden" name="client_memory" data-client-signal="memory">
            <input type="hidden" name="client_platform" data-client-signal="platform">

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">
                        {{ __('ui.name') }} <span class="text-[var(--page-danger)]" aria-hidden="true">*</span>
                    </label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" autocomplete="name"
                        @class(['field-control w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('name')])
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                        @if ($errors->has('name')) aria-describedby="name-error" @endif>
                    @error('name')
                        <p id="name-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">
                        {{ __('ui.email') }} <span class="text-[var(--page-danger)]" aria-hidden="true">*</span>
                    </label>
                    <input id="email" name="email" type="email" dir="ltr" value="{{ old('email') }}" required maxlength="255" autocomplete="email"
                        @class(['field-control w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('email')])
                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                        @if ($errors->has('email')) aria-describedby="email-error" @endif>
                    @error('email')
                        <p id="email-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="phone" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">
                    {{ __('ui.phone') }} <span class="text-[var(--page-danger)]" aria-hidden="true">*</span>
                </label>
                <div dir="ltr" class="flex overflow-hidden rounded-xl">
                    <span class="inline-flex shrink-0 items-center gap-2 border border-r-0 border-[var(--page-border)] bg-[var(--page-surface-soft)] px-3 text-sm text-[var(--page-text)]" aria-label="{{ __('ui.country_name') }}">
                        <span aria-hidden="true">🇪🇬</span>
                        <span>{{ __('ui.country_prefix') }}</span>
                    </span>
                    <input id="phone" name="phone" type="tel" dir="ltr" inputmode="tel" value="{{ old('phone') }}" required autocomplete="tel-national"
                        placeholder="01012345678"
                        @class(['field-control min-w-0 flex-1 rounded-none rounded-r-xl px-4 py-3', 'border-red-400' => $errors->has('phone')])
                        aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                        aria-describedby="phone-hint{{ $errors->has('phone') ? ' phone-error' : '' }}">
                </div>
                <p id="phone-hint" class="mt-2 text-xs text-[var(--page-text-muted)]">{{ __('ui.phone_hint') }}</p>
                @error('phone')
                    <p id="phone-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="governorate" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">
                    {{ __('ui.governorate') }} <span class="text-[var(--page-danger)]" aria-hidden="true">*</span>
                </label>
                <select id="governorate" name="governorate" required @class(['field-control w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('governorate')]) aria-invalid="{{ $errors->has('governorate') ? 'true' : 'false' }}" @if ($errors->has('governorate')) aria-describedby="governorate-error" @endif>
                    <option value="">{{ __('ui.select_governorate') }}</option>
                    @foreach ($governorates as $value => $label)
                        <option value="{{ $value }}" @selected(old('governorate') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('governorate')<p id="governorate-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface-soft)] p-4">
                <label for="whatsapp_same_as_phone" class="flex cursor-pointer items-center gap-3 text-sm font-medium text-[var(--page-text)]">
                    <input id="whatsapp_same_as_phone" name="whatsapp_same_as_phone" type="checkbox" value="1"
                        @checked(old('whatsapp_same_as_phone')) data-whatsapp-same
                        class="size-4 rounded border-[var(--page-border)] bg-[var(--page-surface-elevated)] accent-[var(--page-accent)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]"
                        aria-invalid="{{ $errors->has('whatsapp_same_as_phone') ? 'true' : 'false' }}"
                        @if ($errors->has('whatsapp_same_as_phone')) aria-describedby="whatsapp-same-error" @endif>
                    <span>{{ __('ui.whatsapp_same_as_phone') }}</span>
                </label>
                @error('whatsapp_same_as_phone')
                    <p id="whatsapp-same-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>
                @enderror

                <div class="mt-4" data-whatsapp-field>
                    <label for="whatsapp_number" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">
                        {{ __('ui.whatsapp_number') }} <span class="text-[var(--page-danger)]" aria-hidden="true">*</span>
                    </label>
                    <div dir="ltr" class="flex overflow-hidden rounded-xl">
                        <span class="inline-flex shrink-0 items-center gap-2 border border-r-0 border-[var(--page-border)] bg-[var(--page-surface-soft)] px-3 text-sm text-[var(--page-text)]" aria-label="{{ __('ui.country_name') }}">
                            <span aria-hidden="true">🇪🇬</span>
                            <span>{{ __('ui.country_prefix') }}</span>
                        </span>
                        <input id="whatsapp_number" name="whatsapp_number" type="tel" dir="ltr" inputmode="tel" value="{{ old('whatsapp_number') }}" required autocomplete="tel"
                            placeholder="01012345678"
                            @class(['field-control min-w-0 flex-1 rounded-none rounded-r-xl px-4 py-3', 'border-red-400' => $errors->has('whatsapp_number')])
                            aria-invalid="{{ $errors->has('whatsapp_number') ? 'true' : 'false' }}"
                            aria-describedby="whatsapp-hint{{ $errors->has('whatsapp_number') ? ' whatsapp-error' : '' }}">
                    </div>
                    <p id="whatsapp-hint" class="mt-2 text-xs text-[var(--page-text-muted)]">{{ __('ui.whatsapp_hint') }}</p>
                    @error('whatsapp_number')
                        <p id="whatsapp-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="address" class="mb-2 flex items-center justify-between text-sm font-semibold text-[var(--page-text)]">
                    <span>{{ __('ui.address') }}</span>
                    <span class="text-xs font-normal text-[var(--page-text-muted)]">{{ __('ui.optional') }}</span>
                </label>
                <textarea id="address" name="address" rows="3" maxlength="500" autocomplete="street-address"
                    @class(['field-control w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('address')])
                    aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}"
                    @if ($errors->has('address')) aria-describedby="address-error" @endif>{{ old('address') }}</textarea>
                @error('address')
                    <p id="address-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                @foreach (['password' => __('ui.password'), 'password_confirmation' => __('ui.password_confirmation')] as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">
                            {{ $label }} <span class="text-[var(--page-danger)]" aria-hidden="true">*</span>
                        </label>
                        <div class="relative">
                            <input id="{{ $field }}" name="{{ $field }}" type="password" dir="ltr" required autocomplete="new-password"
                                @class(['field-control w-full rounded-xl px-4 py-3 pl-12', 'border-red-400' => $errors->has($field)])
                                aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}"
                                @if ($errors->has($field)) aria-describedby="{{ $field }}-error" @endif>
                            <button type="button" data-password-toggle="{{ $field }}"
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
                        @error($field)
                            <p id="{{ $field }}-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div>
                <label for="terms_consent" class="flex items-start gap-3 text-sm leading-6 text-[var(--page-text)]">
                    <input id="terms_consent" name="terms_consent" type="checkbox" value="1" @checked(old('terms_consent'))
                        class="mt-1 size-4 shrink-0 rounded border-[var(--page-border)] accent-[var(--page-accent)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]"
                        aria-invalid="{{ $errors->has('terms_consent') ? 'true' : 'false' }}"
                        @if ($errors->has('terms_consent')) aria-describedby="terms-consent-error" @endif>
                    <span>
                        أوافق على
                        <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[var(--page-accent)] underline">الشروط والأحكام</a>
                        و
                        <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[var(--page-accent)] underline">سياسة الخصوصية</a>
                    </span>
                </label>
                @error('terms_consent')
                    <p id="terms-consent-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-xl bg-[var(--page-accent)] px-5 py-3.5 font-bold text-[var(--page-accent-contrast)] shadow-lg shadow-[var(--page-shadow)] transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                {{ __('ui.create_account') }}
            </button>
        </form>
        @else
            <div class="rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface-soft)] p-5 text-center text-sm leading-7 text-[var(--page-text)]" role="status">
                التسجيل متوقف مؤقتًا حتى يتم نشر الشروط والأحكام وسياسة الخصوصية ومراجعتهما.
            </div>
        @endif

        <p class="mt-4 text-center text-xs text-[var(--page-text-muted)]">{{ __('ui.access_log_privacy_notice') }}</p>

        <p class="mt-6 text-center text-sm text-[var(--page-text-muted)]">
            {{ __('ui.already_have_account') }}
            <a href="{{ route('login') }}" class="font-semibold text-[var(--page-accent)] underline-offset-4 hover:underline focus-visible:rounded focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]">
                {{ __('ui.login') }}
            </a>
        </p>
    </section>
@endsection
