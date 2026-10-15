@extends('layouts.app')

@section('title', 'تأكيد الموافقة | '.__('ui.brand'))
@section('main_class', 'mx-auto flex min-h-screen w-full max-w-3xl items-center justify-center px-4 py-10 sm:px-6')

@section('content')
    <section class="w-full rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] p-6 shadow-xl shadow-[var(--page-shadow)] sm:p-10" dir="rtl">
        <h1 class="text-2xl font-black text-[var(--page-text)]">تم تحديث الشروط والسياسات</h1>
        <p class="mt-3 text-sm leading-7 text-[var(--page-text-muted)]">يرجى مراجعة النسخ الحالية والموافقة عليها للمتابعة.</p>

        @if ($pages === null)
            <p class="mt-6 rounded-xl border border-[var(--page-border)] bg-[var(--page-surface-soft)] p-4 text-sm leading-7" role="status">
                الصفحات القانونية غير متاحة مؤقتًا. يمكنك تسجيل الخروج والمحاولة لاحقًا.
            </p>
        @else
            <div class="mt-5 flex flex-wrap gap-4 text-sm">
                <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[var(--page-accent)] underline">الشروط والأحكام</a>
                <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[var(--page-accent)] underline">سياسة الخصوصية</a>
            </div>

            <form method="POST" action="{{ route('legal.consent.store') }}" class="mt-7 space-y-4">
                @csrf
                <label for="terms_consent" class="flex items-start gap-3 text-sm leading-6 text-[var(--page-text)]">
                    <input id="terms_consent" name="terms_consent" type="checkbox" value="1" @checked(old('terms_consent'))
                        class="mt-1 size-4 shrink-0 accent-[var(--page-accent)]">
                    <span>أوافق على الشروط والأحكام وسياسة الخصوصية.</span>
                </label>
                @error('terms_consent')
                    <p class="text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>
                @enderror
                <button type="submit" class="rounded-xl bg-[var(--page-accent)] px-5 py-3 font-bold text-[var(--page-accent-contrast)]">موافقة ومتابعة</button>
            </form>
        @endif
    </section>
@endsection
