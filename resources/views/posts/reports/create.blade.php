@extends('layouts.app')

@section('title', __('ui.home_report_heading'))
@section('main_class', 'mx-auto w-full max-w-2xl px-3 py-5 sm:px-6 sm:py-8')

@section('content')
    <section class="mx-auto w-full space-y-5" aria-labelledby="report-heading">
        <header class="flex items-center justify-between gap-3">
            <a href="{{ route('posts.show', $post) }}" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface)] hover:text-[var(--page-text)]">
                {{ __('ui.back_to_feed') }}
            </a>
            <span class="text-xs font-black uppercase tracking-[0.16em] text-[var(--page-accent-strong)]">QAID</span>
        </header>

        <div class="overflow-hidden rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] shadow-xl shadow-[var(--page-shadow)]">
            <div class="space-y-2 border-b border-[var(--page-border)] p-5 sm:p-7">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[var(--page-accent-strong)]">QAID</p>
                <h1 id="report-heading" class="text-2xl font-black text-[var(--page-text)]">{{ __('ui.home_report_heading') }}</h1>
                <p class="text-sm leading-6 text-[var(--page-text-muted)]">{{ __('ui.home_report_hint') }}</p>
            </div>

            <div class="flex items-start gap-3 border-b border-[var(--page-border)] p-5 sm:p-6">
                @if ($post->images->isNotEmpty())
                    @php($postImage = $post->images->first())
                    <img src="{{ route('posts.images.show', $postImage) }}" alt="" width="80" height="80" class="size-20 shrink-0 rounded-2xl border border-[var(--page-border)] object-cover">
                @endif
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-[var(--page-text-muted)]">{{ $post->user->name }}</p>
                    <p class="mt-1 line-clamp-4 break-words text-sm font-semibold leading-6 text-[var(--page-text)]">{{ $post->caption }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('posts.reports.store', $post) }}" class="space-y-4 p-5 sm:p-7">
                @csrf
                <div>
                    <label for="report-reason" class="block text-sm font-bold text-[var(--page-text)]">{{ __('ui.report_reason') }}</label>
                    <textarea id="report-reason" name="reason" rows="6" maxlength="2000" required class="field-control mt-2 min-h-36 w-full resize-y rounded-2xl px-4 py-3 text-sm leading-7" placeholder="{{ __('ui.report_reason_placeholder') }}">{{ old('reason') }}</textarea>
                    <p class="mt-2 min-h-5 text-sm text-[var(--page-danger)]" role="alert">{{ $errors->first('reason') }}</p>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-[var(--page-border)] pt-4 sm:flex-row sm:justify-end">
                    <a href="{{ route('posts.show', $post) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[var(--page-border)] px-5 text-sm font-semibold text-[var(--page-text)] transition hover:bg-[var(--page-surface-soft)]">
                        {{ __('ui.cancel') }}
                    </a>
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[var(--page-danger)] px-6 text-sm font-bold text-white transition hover:brightness-95">
                        {{ __('ui.submit_report') }}
                    </button>
                </div>
            </form>
        </div>
    </section>
@endsection
