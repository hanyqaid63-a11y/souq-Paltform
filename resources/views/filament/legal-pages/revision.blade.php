@php
    $safeRevisionContent = app(\App\Support\LegalPageSanitizer::class)->sanitize($revision->content);
@endphp

<section class="space-y-4" dir="rtl">
    <h2 class="text-lg font-bold">{{ $revision->title }}</h2>
    <div class="max-h-[60vh] overflow-auto rounded-xl border border-gray-200 p-4 leading-7 dark:border-gray-700">
        {!! $safeRevisionContent !!}
    </div>
</section>
