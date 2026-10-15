@extends('layouts.app')

@section('title', $page->title.' | '.__('ui.brand'))
@section('robots', 'index')
@section('main_class', 'mx-auto w-full max-w-6xl px-4 py-10 sm:px-6')

@section('content')
    <article class="mx-auto w-full max-w-4xl rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] p-6 shadow-xl shadow-[var(--page-shadow)] sm:p-10" dir="rtl">
        <header class="mb-8 border-b border-[var(--page-border)] pb-6">
            <h1 class="text-3xl font-black leading-tight text-[var(--page-text)] sm:text-4xl">{{ $page->title }}</h1>
            <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-[var(--page-text-muted)]">
                <p>آخر تحديث: <time datetime="{{ $page->updated_at->toDateString() }}">{{ $page->updated_at->translatedFormat('j F Y') }}</time></p>
                <p>الإصدار {{ $page->version }}</p>
            </div>
        </header>

        @if ($tableOfContents !== [])
            <nav class="mb-8 rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface-soft)] p-5" aria-label="محتويات الصفحة">
                <h2 class="mb-3 text-lg font-bold text-[var(--page-text)]">محتويات الصفحة</h2>
                <ol class="list-inside list-decimal space-y-2 text-sm leading-6 text-[var(--page-text)]">
                    @foreach ($tableOfContents as $item)
                        <li><a href="#{{ $item['id'] }}" class="text-[var(--page-accent)] underline-offset-4 hover:underline">{{ $item['title'] }}</a></li>
                    @endforeach
                </ol>
            </nav>
        @endif

        <div class="overflow-x-auto text-[var(--page-text)] [&_a]:text-[var(--page-accent)] [&_a]:underline [&_blockquote]:border-e-4 [&_blockquote]:border-[var(--page-accent)] [&_blockquote]:pe-4 [&_blockquote]:text-[var(--page-text-muted)] [&_h2]:mb-3 [&_h2]:mt-9 [&_h2]:scroll-mt-8 [&_h2]:text-2xl [&_h2]:font-bold [&_h3]:mb-2 [&_h3]:mt-7 [&_h3]:text-xl [&_h3]:font-bold [&_h4]:mb-2 [&_h4]:mt-6 [&_h4]:text-lg [&_h4]:font-bold [&_hr]:my-6 [&_li]:my-1 [&_ol]:my-4 [&_ol]:list-inside [&_ol]:list-decimal [&_p]:my-4 [&_p]:leading-8 [&_table]:my-5 [&_table]:w-full [&_table]:border-collapse [&_td]:border [&_td]:border-[var(--page-border)] [&_td]:p-2 [&_th]:border [&_th]:border-[var(--page-border)] [&_th]:bg-[var(--page-surface-soft)] [&_th]:p-2 [&_ul]:my-4 [&_ul]:list-inside [&_ul]:list-disc">
            {!! $content !!}
        </div>
    </article>
@endsection
