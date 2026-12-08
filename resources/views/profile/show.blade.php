@extends('layouts.app')

@section('title', __('ui.profile_title'))
@section('description', 'إدارة الملف الشخصي وبيانات الحساب وإعداداته.')
@section('robots', 'noindex, nofollow, noarchive')
@section('main_class', 'min-h-screen w-full px-3 py-5 sm:px-6 sm:py-8')

@section('content')
    <div class="mx-auto w-full min-w-0 max-w-[960px] space-y-5">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-full border border-[var(--page-accent)]/30 bg-[var(--page-surface)]/80 px-3 py-1.5 text-xs font-bold tracking-wide text-[var(--page-accent-strong)] transition hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
            <span class="size-2 rounded-full bg-[var(--page-accent)]" aria-hidden="true"></span>
            الرئيسية
        </a>

        @if (session('status'))
            <p class="rounded-xl border border-emerald-700/60 bg-emerald-950/50 px-4 py-3 text-sm text-emerald-200" role="status">
                {{ session('status') }}
            </p>
        @endif

        <section class="rounded-[30px] border border-[var(--page-border)] bg-[var(--page-surface)] shadow-2xl shadow-[var(--page-shadow)]" aria-labelledby="profile-heading">
            <div class="relative aspect-[2.3/1] min-h-36 overflow-hidden rounded-t-[30px] bg-gradient-to-l from-[#263442] via-[#5b6258] to-[#a17d3d] sm:aspect-[3.2/1] sm:min-h-52">
                <img id="cover-preview" src="{{ $user->cover_url ?? '' }}" data-original-src="{{ $user->cover_url ?? '' }}" alt="" class="{{ $user->cover_url ? 'block' : 'hidden' }} size-full object-cover" @if (! $user->cover_url) hidden @endif>
                <div id="cover-placeholder" class="absolute inset-0 bg-gradient-to-br from-[#263442] via-[#5b6258] to-[#b8862d] {{ $user->cover_url ? 'hidden' : '' }}" @if ($user->cover_url) hidden @endif aria-hidden="true"></div>
                <div class="absolute inset-x-0 top-0 flex flex-wrap items-start justify-between gap-2 bg-gradient-to-b from-black/75 via-black/35 to-transparent p-3 sm:p-5">
                    @if (! $user->cover_path || $errors->has('cover'))
                        <form method="POST" action="{{ route('profile.cover.store') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2" data-profile-image-form data-preview="#cover-preview" data-placeholder="#cover-placeholder" data-max-bytes="{{ config('souq.profile_image.cover_max_kb') * 1024 }}" data-max-mb="{{ config('souq.profile_image.cover_max_kb') / 1024 }}">
                            @csrf
                            <input id="cover-file" type="file" name="cover" accept="image/webp" class="peer sr-only" data-profile-file aria-invalid="{{ $errors->has('cover') ? 'true' : 'false' }}" @if ($errors->has('cover')) aria-describedby="cover-server-error" @endif>
                            <label for="cover-file" class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-white/25 bg-slate-950/45 px-4 py-2 text-sm font-semibold text-white shadow-lg backdrop-blur-md transition hover:bg-slate-950/65 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[var(--page-accent)]">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8.5A2.5 2.5 0 0 1 6.5 6h2l1.5-2h4l1.5 2h2A2.5 2.5 0 0 1 20 8.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5v-9Z"/>
                                    <circle cx="12" cy="12.5" r="3.5"/>
                                </svg>
                                {{ __('ui.edit_cover') }}
                            </label>
                            <div class="hidden flex flex-wrap items-center gap-2" data-upload-actions>
                                <button type="submit" class="rounded-full bg-[var(--page-accent)] px-4 py-2 text-sm font-bold text-[var(--page-accent-contrast)] shadow-lg transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50" data-upload-save>
                                    {{ __('ui.save_image') }}
                                </button>
                                <button type="button" class="rounded-full border border-white/25 bg-slate-950/45 px-4 py-2 text-sm font-semibold text-white backdrop-blur-md transition hover:bg-slate-950/65" data-upload-cancel>
                                    {{ __('ui.cancel') }}
                                </button>
                                <p class="w-full rounded-full bg-slate-950/45 px-3 py-1.5 text-xs text-white/90 backdrop-blur-md" data-webp-rule>{{ __('ui.webp_only_rule') }}</p>
                                <p class="hidden w-full rounded-lg bg-red-950/80 px-3 py-2 text-xs text-red-100" role="alert" data-upload-error></p>
                            </div>
                            @error('cover')
                                <p id="cover-server-error" class="w-full rounded-lg bg-red-950/80 px-3 py-2 text-sm font-semibold text-red-100" role="alert">{{ $message }}</p>
                            @enderror
                        </form>
                    @endif
                    @if ($user->cover_path)
                        <form method="POST" action="{{ route('profile.cover.destroy') }}" class="mb-0 ms-auto">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-full border border-white/25 bg-slate-950/45 px-4 py-2 text-sm font-semibold text-white shadow-lg backdrop-blur-md transition hover:bg-red-950/70">
                                {{ __('ui.remove_cover') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="px-4 pb-5 sm:px-8 sm:pb-7">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="relative -mt-12 size-28 shrink-0 self-start rounded-full border-4 border-[var(--page-surface)] bg-[var(--page-surface-soft)] shadow-xl shadow-[var(--page-shadow)] sm:-mt-16 sm:size-36 sm:self-auto">
                            <img id="avatar-preview" src="{{ $user->avatar_url ?? '' }}" data-original-src="{{ $user->avatar_url ?? '' }}" alt="{{ $user->name }}" class="{{ $user->avatar_url ? 'block' : 'hidden' }} size-full rounded-full object-cover" @if (! $user->avatar_url) hidden @endif>
                            <div id="avatar-placeholder" class="absolute inset-0 grid place-items-center rounded-full bg-gradient-to-br from-[var(--page-accent)] to-[var(--page-accent-strong)] text-4xl font-bold text-[var(--page-accent-contrast)] {{ $user->avatar_url ? 'hidden' : '' }}" @if ($user->avatar_url) hidden @endif aria-hidden="true">
                                {{ mb_substr($user->name, 0, 1) }}
                            </div>
                            <form method="POST" action="{{ route('profile.avatar.store') }}" enctype="multipart/form-data" class="absolute bottom-1 left-1 z-50" data-profile-image-form data-convert-to-webp data-preview="#avatar-preview" data-placeholder="#avatar-placeholder" data-max-bytes="{{ config('souq.profile_image.avatar_max_kb') * 1024 }}" data-max-mb="{{ config('souq.profile_image.avatar_max_kb') / 1024 }}">
                                @csrf
                                <input id="avatar-file" type="file" name="avatar" accept="image/*" class="peer sr-only" data-profile-file aria-invalid="{{ $errors->has('avatar') ? 'true' : 'false' }}" @if ($errors->has('avatar')) aria-describedby="avatar-server-error" @endif>
                                <label for="avatar-file" class="inline-flex size-9 cursor-pointer items-center justify-center rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] text-[var(--page-text)] shadow-lg transition hover:bg-[var(--page-surface-soft)] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[var(--page-accent)]" aria-label="{{ __('ui.edit_avatar') }}">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8.5A2.5 2.5 0 0 1 6.5 6h2l1.5-2h4l1.5 2h2A2.5 2.5 0 0 1 20 8.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5v-9Z"/>
                                        <circle cx="12" cy="12.5" r="3.5"/>
                                    </svg>
                                </label>
                                <div class="absolute start-0 top-11 z-50 hidden min-w-52 rounded-xl border border-[var(--page-border)] bg-[var(--page-surface)] p-3 shadow-xl" data-upload-actions>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="submit" class="rounded-lg bg-[var(--page-accent)] px-3 py-2 text-xs font-bold text-[var(--page-accent-contrast)] disabled:cursor-not-allowed disabled:opacity-50" data-upload-save>
                                            {{ __('ui.save_image') }}
                                        </button>
                                        <button type="button" class="rounded-lg border border-[var(--page-border)] px-3 py-2 text-xs font-semibold text-[var(--page-text)]" data-upload-cancel>
                                            {{ __('ui.cancel') }}
                                        </button>
                                    </div>
                                    <p class="mt-2 text-xs text-[var(--page-text-muted)]" data-webp-rule>{{ __('ui.avatar_auto_convert_rule') }}</p>
                                    <p class="mt-1 hidden text-xs text-red-300" role="alert" data-upload-error></p>
                                </div>
                                @error('avatar')
                                    <p id="avatar-server-error" class="absolute start-0 top-24 z-10 w-56 rounded-lg bg-[var(--page-surface)] p-2 text-xs text-red-300" role="alert">{{ $message }}</p>
                                @enderror
                            </form>
                            @if ($user->avatar_path)
                                <form method="POST" action="{{ route('profile.avatar.destroy') }}" class="absolute left-1 top-1">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex size-8 items-center justify-center rounded-full border border-[var(--page-border)] bg-[var(--page-surface)]/90 text-[var(--page-text)] transition hover:bg-[var(--page-danger)]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]" aria-label="{{ __('ui.remove_avatar') }}">
                                        <span aria-hidden="true">×</span>
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="min-w-0 pb-1">
                            <h1 id="profile-heading" class="break-words text-2xl font-bold text-[var(--page-text)] sm:text-3xl">{{ $user->name }}</h1>
                            @if ($user->bio)
                                <p class="mt-1 max-w-2xl break-words text-sm text-[var(--page-text-muted)]">{{ $user->bio }}</p>
                            @endif
                            <div class="mt-3 flex flex-wrap gap-2 text-xs text-[var(--page-text-muted)] sm:text-sm">
                                @if ($user->phone)
                                    <span dir="ltr" class="inline-flex items-center gap-1.5 rounded-full border border-[var(--page-border)] bg-[var(--page-surface-soft)] px-3 py-1.5">
                                        <span class="font-semibold text-[var(--page-accent-strong)]">{{ __('ui.profile_phone') }}:</span>
                                        {{ $user->phone }}
                                    </span>
                                @endif
                                @if ($user->address)
                                    <span class="inline-flex min-w-0 items-center gap-1.5 rounded-full border border-[var(--page-border)] bg-[var(--page-surface-soft)] px-3 py-1.5">
                                        <span class="shrink-0 font-semibold text-[var(--page-accent-strong)]">{{ __('ui.profile_address') }}:</span>
                                        <span class="break-words">{{ $user->address }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <a href="#edit-info" class="relative z-20 inline-flex shrink-0 self-end items-center justify-center rounded-full bg-[var(--page-accent)] px-5 py-2.5 text-sm font-bold text-[var(--page-accent-contrast)] shadow-md shadow-[var(--page-shadow)] transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                        {{ __('ui.edit_profile') }}
                    </a>
                </div>
            </div>
        </section>

        <nav class="flex flex-wrap gap-2 border-b border-[var(--page-border)] px-1" aria-label="{{ __('ui.profile_title') }}" data-profile-tabs>
            <a href="#overview" class="rounded-t-xl border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-[var(--page-text-muted)] transition hover:text-[var(--page-text)] aria-[current=page]:border-[var(--page-accent)] aria-[current=page]:text-[var(--page-accent)]">
                {{ __('ui.profile_overview') }}
            </a>
            <a href="#edit-info" class="rounded-t-xl border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-[var(--page-text-muted)] transition hover:text-[var(--page-text)] aria-[current=page]:border-[var(--page-accent)] aria-[current=page]:text-[var(--page-accent)]">
                {{ __('ui.edit_info') }}
            </a>
            <a href="#change-password" class="rounded-t-xl border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-[var(--page-text-muted)] transition hover:text-[var(--page-text)] aria-[current=page]:border-[var(--page-accent)] aria-[current=page]:text-[var(--page-accent)]">
                {{ __('ui.change_password') }}
            </a>
        </nav>

        <section id="overview" class="rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] p-5 shadow-xl shadow-[var(--page-shadow)] sm:p-8" data-profile-panel="overview" aria-labelledby="overview-heading">
            <h2 id="overview-heading" class="text-xl font-bold text-[var(--page-text)]">{{ __('ui.profile_overview') }}</h2>
            <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ([
                    __('ui.profile_name') => $user->name,
                    __('ui.profile_email') => $user->email,
                    __('ui.profile_phone') => $user->phone,
                    __('ui.profile_whatsapp') => $user->whatsapp_number,
                    __('ui.governorate') => $user->governorate?->label(),
                    __('ui.profile_address') => $user->address,
                    __('ui.profile_bio') => $user->bio,
                ] as $label => $value)
                    <div class="min-w-0 rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface-soft)] p-4">
                        <dt class="text-xs font-semibold text-[var(--page-text-muted)]">{{ $label }}</dt>
                        <dd class="mt-1 break-words text-sm text-[var(--page-text)]">{{ filled($value) ? $value : __('ui.no_profile_value') }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section id="edit-info" class="rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] p-5 shadow-xl shadow-[var(--page-shadow)] sm:p-8" data-profile-panel="edit-info" @if ($errors->hasAny(['name', 'email', 'email_current_password', 'phone', 'whatsapp_number', 'whatsapp_same_as_phone', 'address', 'governorate', 'bio'])) data-has-errors @endif aria-labelledby="edit-info-heading">
            <h2 id="edit-info-heading" class="text-xl font-bold text-[var(--page-text)]">{{ __('ui.edit_info') }}</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="mt-5 space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="profile_tab" value="edit-info">

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label for="profile-name" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.profile_name') }}</label>
                        <input id="profile-name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name" @class(['field-control min-w-0 w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('name')]) aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @if ($errors->has('name')) aria-describedby="profile-name-error" @endif>
                        @error('name')<p id="profile-name-error" class="mt-2 text-sm text-red-300" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div class="min-w-0">
                        <label for="profile-email" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.profile_email') }}</label>
                        <input id="profile-email" name="email" type="email" dir="ltr" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email" @class(['field-control min-w-0 w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('email')]) aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @if ($errors->has('email')) aria-describedby="profile-email-error" @endif>
                        @error('email')<p id="profile-email-error" class="mt-2 text-sm text-red-300" role="alert">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="profile-email-current-password" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.current_password') }}</label>
                    <input id="profile-email-current-password" name="email_current_password" type="password" autocomplete="current-password" class="field-control min-w-0 w-full rounded-xl px-4 py-3" aria-invalid="{{ $errors->has('email_current_password') ? 'true' : 'false' }}" @if ($errors->has('email_current_password')) aria-describedby="profile-email-current-password-error" @endif>
                    @error('email_current_password')<p id="profile-email-current-password-error" class="mt-2 text-sm text-red-300" role="alert">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="profile-phone" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.profile_phone') }}</label>
                        <div dir="ltr" class="flex overflow-hidden rounded-xl">
                            <span class="inline-flex shrink-0 items-center gap-2 border border-r-0 border-[var(--page-border)] bg-[var(--page-surface-soft)] px-3 text-sm text-[var(--page-text-muted)]" aria-label="{{ __('ui.country_name') }}">
                                <span aria-hidden="true">🇪🇬</span>
                                <span>{{ __('ui.country_prefix') }}</span>
                            </span>
                            <input id="profile-phone" name="phone" type="tel" dir="ltr" inputmode="tel" value="{{ old('phone', $user->phone) }}" required autocomplete="tel" placeholder="01012345678" @class(['field-control min-w-0 flex-1 rounded-none rounded-r-xl px-4 py-3', 'border-red-400' => $errors->has('phone')]) aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}" @if ($errors->has('phone')) aria-describedby="profile-phone-error" @endif>
                        </div>
                        @error('phone')<p id="profile-phone-error" class="mt-2 text-sm text-red-300" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div data-profile-whatsapp-field>
                        <label for="profile-whatsapp" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.profile_whatsapp') }}</label>
                        <div dir="ltr" class="flex overflow-hidden rounded-xl">
                            <span class="inline-flex shrink-0 items-center gap-2 border border-r-0 border-[var(--page-border)] bg-[var(--page-surface-soft)] px-3 text-sm text-[var(--page-text-muted)]" aria-label="{{ __('ui.country_name') }}">
                                <span aria-hidden="true">🇪🇬</span>
                                <span>{{ __('ui.country_prefix') }}</span>
                            </span>
                            <input id="profile-whatsapp" name="whatsapp_number" type="tel" dir="ltr" inputmode="tel" value="{{ old('whatsapp_number', $user->whatsapp_number) }}" autocomplete="tel" placeholder="01012345678" @class(['field-control min-w-0 flex-1 rounded-none rounded-r-xl px-4 py-3', 'border-red-400' => $errors->has('whatsapp_number')]) aria-invalid="{{ $errors->has('whatsapp_number') ? 'true' : 'false' }}" @if ($errors->has('whatsapp_number')) aria-describedby="profile-whatsapp-error" @endif>
                        </div>
                        @error('whatsapp_number')<p id="profile-whatsapp-error" class="mt-2 text-sm text-red-300" role="alert">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <input type="hidden" name="whatsapp_same_as_phone" value="0">
                    <label for="profile-same-phone" class="flex cursor-pointer items-center gap-3 text-sm font-medium text-[var(--page-text)]">
                        <input id="profile-same-phone" name="whatsapp_same_as_phone" type="checkbox" value="1" @checked(old('whatsapp_same_as_phone', $user->phone === $user->whatsapp_number)) class="size-4 rounded border-[var(--page-border)] bg-[var(--page-surface-soft)] accent-[var(--page-accent)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                        {{ __('ui.same_as_phone') }}
                    </label>
                </div>

                <div>
                    <label for="profile-address" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.profile_address') }}</label>
                    <textarea id="profile-address" name="address" rows="3" maxlength="500" autocomplete="street-address" @class(['field-control min-w-0 w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('address')]) aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}" @if ($errors->has('address')) aria-describedby="profile-address-error" @endif>{{ old('address', $user->address) }}</textarea>
                    @error('address')<p id="profile-address-error" class="mt-2 text-sm text-red-300" role="alert">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="profile-governorate" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.governorate') }} <span class="text-[var(--page-danger)]" aria-hidden="true">*</span></label>
                    <select id="profile-governorate" name="governorate" required @class(['field-control min-w-0 w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('governorate')]) aria-invalid="{{ $errors->has('governorate') ? 'true' : 'false' }}" @if ($errors->has('governorate')) aria-describedby="profile-governorate-error" @endif>
                        <option value="">{{ __('ui.select_governorate') }}</option>
                        @foreach ($governorates as $value => $label)
                            <option value="{{ $value }}" @selected(old('governorate', $user->governorate?->value) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('governorate')<p id="profile-governorate-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="profile-bio" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.profile_bio') }}</label>
                    <textarea id="profile-bio" name="bio" rows="3" maxlength="160" @class(['field-control min-w-0 w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('bio')]) aria-invalid="{{ $errors->has('bio') ? 'true' : 'false' }}" @if ($errors->has('bio')) aria-describedby="profile-bio-error" @endif>{{ old('bio', $user->bio) }}</textarea>
                    @error('bio')<p id="profile-bio-error" class="mt-2 text-sm text-red-300" role="alert">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="w-full rounded-xl bg-[var(--page-accent)] px-5 py-3 font-bold text-[var(--page-accent-contrast)] transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)] sm:w-auto">
                    {{ __('ui.edit_profile') }}
                </button>
            </form>
        </section>

        <section id="change-password" class="rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] p-5 shadow-xl shadow-[var(--page-shadow)] sm:p-8" data-profile-panel="change-password" @if ($errors->hasAny(['current_password', 'password'])) data-has-errors @endif aria-labelledby="change-password-heading">
            <h2 id="change-password-heading" class="text-xl font-bold text-[var(--page-text)]">{{ __('ui.change_password') }}</h2>
            <form method="POST" action="{{ route('profile.password.update') }}" class="mt-5 space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="profile_tab" value="change-password">

                <div>
                    <label for="password-current" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.current_password') }}</label>
                    <input id="password-current" name="current_password" type="password" required autocomplete="current-password" @class(['field-control min-w-0 w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('current_password')]) aria-invalid="{{ $errors->has('current_password') ? 'true' : 'false' }}" @if ($errors->has('current_password')) aria-describedby="password-current-error" @endif>
                    @error('current_password')<p id="password-current-error" class="mt-2 text-sm text-red-300" role="alert">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password-new" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.new_password') }}</label>
                        <input id="password-new" name="password" type="password" required autocomplete="new-password" @class(['field-control min-w-0 w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('password')]) aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @if ($errors->has('password')) aria-describedby="password-new-error" @endif>
                        @error('password')<p id="password-new-error" class="mt-2 text-sm text-red-300" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password-confirmation" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.new_password_confirmation') }}</label>
                        <input id="password-confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field-control min-w-0 w-full rounded-xl px-4 py-3" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                    </div>
                </div>

                <button type="submit" class="w-full rounded-xl bg-[var(--page-accent)] px-5 py-3 font-bold text-[var(--page-accent-contrast)] transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)] sm:w-auto">
                    {{ __('ui.change_password') }}
                </button>
            </form>
        </section>
    </div>

    <script>
        (() => {
            const tabs = [...document.querySelectorAll('[data-profile-tabs] a')];
            const panels = [...document.querySelectorAll('[data-profile-panel]')];
            const validPanels = new Set(panels.map((panel) => panel.dataset.profilePanel));

            const activatePanel = (name) => {
                const activeName = validPanels.has(name) ? name : 'overview';

                panels.forEach((panel) => {
                    panel.hidden = panel.dataset.profilePanel !== activeName;
                });
                tabs.forEach((tab) => {
                    if (tab.hash === `#${activeName}`) {
                        tab.setAttribute('aria-current', 'page');
                    } else {
                        tab.removeAttribute('aria-current');
                    }
                });
            };

            const activateFromLocation = () => {
                const oldPanel = @json(old('profile_tab'));
                const preferredPanel = validPanels.has(oldPanel)
                    ? oldPanel
                    : panels.find((panel) => panel.hasAttribute('data-has-errors'))?.dataset.profilePanel;
                const name = location.hash.slice(1) || preferredPanel || 'overview';

                activatePanel(name);
            };

            window.addEventListener('hashchange', activateFromLocation);
            activateFromLocation();

            const sameAsPhone = document.querySelector('#profile-same-phone');
            const whatsappField = document.querySelector('[data-profile-whatsapp-field]');
            const whatsappInput = document.querySelector('#profile-whatsapp');
            const syncWhatsappField = () => {
                whatsappField.hidden = sameAsPhone.checked;
                whatsappInput.required = !sameAsPhone.checked;
            };

            sameAsPhone.addEventListener('change', syncWhatsappField);
            syncWhatsappField();

            document.querySelectorAll('[data-profile-image-form]').forEach((form) => {
                const input = form.querySelector('[data-profile-file]');
                const actions = form.querySelector('[data-upload-actions]');
                const saveButton = form.querySelector('[data-upload-save]');
                const cancelButton = form.querySelector('[data-upload-cancel]');
                const errorMessage = form.querySelector('[data-upload-error]');
                const webpRule = form.querySelector('[data-webp-rule]');
                const preview = document.querySelector(form.dataset.preview);
                const placeholder = document.querySelector(form.dataset.placeholder);
                const shouldConvert = form.hasAttribute('data-convert-to-webp');
                const originalRule = webpRule.textContent;
                const maxBytes = Number(form.dataset.maxBytes);
                const sizeError = shouldConvert
                    ? @json(__('ui.profile_image_size_error', ['size' => '__SIZE__'])).replace('__SIZE__', form.dataset.maxMb)
                    : @json(__('ui.webp_client_error', ['size' => '__SIZE__'])).replace('__SIZE__', form.dataset.maxMb);
                let previewUrl = null;
                let selectionId = 0;
                let conversionPending = false;

                const restorePreview = () => {
                    if (previewUrl) {
                        URL.revokeObjectURL(previewUrl);
                        previewUrl = null;
                    }

                    const originalUrl = preview.dataset.originalSrc;
                    preview.src = originalUrl || '';
                    preview.hidden = !originalUrl;
                    preview.classList.toggle('hidden', !originalUrl);
                    placeholder.hidden = Boolean(originalUrl);
                    placeholder.classList.toggle('hidden', Boolean(originalUrl));
                };

                const showPreview = (file) => {
                    if (previewUrl) {
                        URL.revokeObjectURL(previewUrl);
                    }
                    previewUrl = URL.createObjectURL(file);
                    preview.src = previewUrl;
                    preview.hidden = false;
                    preview.classList.remove('hidden');
                    placeholder.hidden = true;
                    placeholder.classList.add('hidden');
                };

                const convertToWebp = async (file) => {
                    const bitmap = await createImageBitmap(file);
                    const canvas = document.createElement('canvas');

                    try {
                        canvas.width = bitmap.width;
                        canvas.height = bitmap.height;

                        const context = canvas.getContext('2d');
                        if (!context) {
                            throw new Error('Image conversion is unavailable.');
                        }

                        context.drawImage(bitmap, 0, 0);

                        const blob = await new Promise((resolve) => {
                            canvas.toBlob(resolve, 'image/webp', 0.9);
                        });

                        if (!blob || blob.type !== 'image/webp') {
                            throw new Error('WebP conversion is unavailable.');
                        }

                        return new File([blob], 'avatar.webp', {
                            type: 'image/webp',
                            lastModified: file.lastModified,
                        });
                    } finally {
                        bitmap.close();
                        canvas.width = 0;
                        canvas.height = 0;
                    }
                };

                input.addEventListener('change', async () => {
                    const currentSelectionId = ++selectionId;
                    const file = input.files?.[0];
                    conversionPending = false;

                    actions.classList.toggle('hidden', !file);
                    errorMessage.classList.add('hidden');
                    errorMessage.textContent = '';
                    webpRule.textContent = originalRule;

                    if (!file) {
                        conversionPending = false;
                        saveButton.disabled = false;
                        restorePreview();

                        return;
                    }

                    if (shouldConvert) {
                        if (file.size > maxBytes) {
                            saveButton.disabled = true;
                            errorMessage.textContent = sizeError;
                            errorMessage.classList.remove('hidden');
                            restorePreview();

                            return;
                        }

                        conversionPending = true;
                        saveButton.disabled = true;
                        webpRule.textContent = @json(__('ui.profile_image_converting'));

                        try {
                            const convertedFile = await convertToWebp(file);

                            if (currentSelectionId !== selectionId) {
                                return;
                            }

                            if (convertedFile.size > maxBytes) {
                                errorMessage.textContent = sizeError;
                                errorMessage.classList.remove('hidden');
                                restorePreview();

                                return;
                            }

                            const transfer = new DataTransfer();
                            transfer.items.add(convertedFile);
                            input.files = transfer.files;
                            showPreview(convertedFile);
                            saveButton.disabled = false;
                        } catch {
                            if (currentSelectionId !== selectionId) {
                                return;
                            }

                            errorMessage.textContent = @json(__('ui.profile_image_conversion_error'));
                            errorMessage.classList.remove('hidden');
                            restorePreview();
                        } finally {
                            if (currentSelectionId === selectionId) {
                                conversionPending = false;
                                webpRule.textContent = originalRule;
                            }
                        }

                        return;
                    }

                    const isAllowed = file.type === 'image/webp' && file.size <= maxBytes;
                    saveButton.disabled = !isAllowed;

                    if (!isAllowed) {
                        errorMessage.textContent = sizeError;
                        errorMessage.classList.remove('hidden');
                        restorePreview();

                        return;
                    }

                    showPreview(file);
                });

                cancelButton.addEventListener('click', () => {
                    selectionId++;
                    conversionPending = false;
                    input.value = '';
                    actions.classList.add('hidden');
                    saveButton.disabled = false;
                    errorMessage.classList.add('hidden');
                    errorMessage.textContent = '';
                    webpRule.textContent = originalRule;
                    restorePreview();
                });

                form.addEventListener('submit', (event) => {
                    const file = input.files?.[0];

                    if (conversionPending) {
                        event.preventDefault();

                        return;
                    }

                    if (!file || file.type !== 'image/webp' || file.size > maxBytes) {
                        event.preventDefault();
                        errorMessage.textContent = shouldConvert
                            ? @json(__('ui.profile_image_conversion_error'))
                            : sizeError;
                        errorMessage.classList.remove('hidden');
                    }
                });
            });
        })();
    </script>
@endsection
