@extends('layouts.app')

@section('title', __('ui.post_create_title'))
@section('main_class', 'mx-auto w-full max-w-4xl px-4 py-8 sm:px-6')

@section('content')
    @php
        $imageErrors = collect($errors->getMessages())
            ->filter(fn ($messages, $field) => str_starts_with($field, 'images'))
            ->flatten()
            ->unique()
            ->values();
        $maxImages = (int) config('souq.posts.max_images');
        $maxImageSizeMb = round((int) config('souq.posts.max_image_kb') / 1024, 1);
    @endphp

    <section class="w-full rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] p-5 shadow-2xl shadow-[var(--page-shadow)] sm:p-8">
        <a href="{{ route('home') }}" class="inline-flex rounded-lg text-sm font-semibold text-[var(--page-accent)] hover:text-[var(--page-text)] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[var(--page-accent)]">
            {{ __('ui.brand') }}
        </a>

        <h1 class="mt-5 text-2xl font-bold text-[var(--page-text)] sm:text-3xl">{{ __('ui.post_create_title') }}</h1>

        @if ($errors->has('caption') && $errors->first('caption') === __('ui.daily_post_limit', ['limit' => (int) config('souq.posts.per_day')]))
            <p class="mt-4 rounded-xl border border-[var(--page-danger)]/40 bg-[var(--page-danger)]/10 px-4 py-3 text-sm text-[var(--page-danger)]" role="alert">
                {{ $errors->first('caption') }}
            </p>
        @elseif (session('status'))
            <p class="mt-4 rounded-xl border border-[var(--page-success)]/40 bg-[var(--page-success)]/10 px-4 py-3 text-sm text-[var(--page-success)]" role="status">
                {{ session('status') }}
            </p>
        @endif

        <form method="POST" action="{{ route('posts.store') }}" enctype="multipart/form-data" data-hashtag-suggestions-url="{{ route('posts.hashtags.suggestions') }}" class="mt-7 space-y-6">
            @csrf

            <div>
                <div class="flex items-center justify-between gap-3">
                    <label for="caption" class="text-sm font-semibold text-[var(--page-text)]">{{ __('ui.post_caption') }}</label>
                    <span id="caption-count" class="text-xs text-[var(--page-text-muted)]" aria-live="polite">0 / 2000</span>
                </div>
                <div class="relative mt-2">
                    <textarea
                        id="caption"
                        name="caption"
                        rows="6"
                        maxlength="2000"
                        required
                        data-hashtag-input
                        aria-invalid="{{ $errors->has('caption') ? 'true' : 'false' }}"
                        aria-describedby="caption-hint caption-error"
                        class="field-control w-full rounded-xl px-4 py-3"
                        placeholder="{{ __('ui.post_caption') }}"
                    >{{ old('caption') }}</textarea>
                    <div data-hashtag-suggestions role="listbox" aria-label="{{ __('ui.hashtag_suggestions') }}" hidden class="absolute inset-x-0 top-full z-30 mt-1 max-h-48 overflow-y-auto rounded-xl border border-[var(--page-border)] bg-[var(--page-surface)] p-1.5 shadow-xl shadow-[var(--page-shadow)]"></div>
                </div>
                <p id="caption-hint" class="mt-2 text-xs text-[var(--page-text-muted)]">{{ __('validation.posts.caption_max') }}</p>
                <p id="caption-error" class="mt-1 min-h-5 text-sm text-[var(--page-danger)]" role="alert">{{ $errors->first('caption') }}</p>
            </div>

            <div>
                <label for="governorate" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.governorate') }} <span class="text-[var(--page-danger)]" aria-hidden="true">*</span></label>
                <select id="governorate" name="governorate" required @class(['field-control w-full rounded-xl px-4 py-3', 'border-red-400' => $errors->has('governorate')]) aria-invalid="{{ $errors->has('governorate') ? 'true' : 'false' }}" @if ($errors->has('governorate')) aria-describedby="governorate-error" @endif>
                    <option value="">{{ __('ui.select_governorate') }}</option>
                    @foreach ($governorates as $value => $label)
                        <option value="{{ $value }}" @selected(old('governorate', auth()->user()->governorate?->value) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('governorate')<p id="governorate-error" class="mt-2 text-sm text-[var(--page-danger)]" role="alert">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="images" class="text-sm font-semibold text-[var(--page-text)]">{{ __('ui.post_images') }}</label>
                <p id="images-hint" class="mt-1 text-xs leading-6 text-[var(--page-text-muted)]">
                    {{ __('ui.post_images_hint', ['max' => $maxImages, 'size' => $maxImageSizeMb]) }}
                    {{ __('ui.post_image_secure_note') }}
                </p>
                <input
                    id="images"
                    name="images[]"
                    type="file"
                    accept="image/jpeg,image/png,image/webp,image/gif,image/bmp"
                    multiple
                    required
                    aria-invalid="{{ $imageErrors->isNotEmpty() ? 'true' : 'false' }}"
                    aria-describedby="images-hint images-count images-error"
                    class="field-control mt-3 w-full cursor-pointer rounded-xl px-4 py-3 file:me-4 file:rounded-lg file:border-0 file:bg-[var(--page-accent)] file:px-4 file:py-2 file:font-bold file:text-[var(--page-accent-contrast)]"
                >
                <p id="images-count" class="mt-2 text-xs text-[var(--page-text-muted)]" aria-live="polite">
                    {{ __('ui.post_count_hint', ['count' => 0, 'max' => $maxImages]) }}
                </p>
                <div id="image-preview" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4" aria-live="polite"></div>
                <div id="client-file-error" class="mt-2 min-h-5 text-sm text-[var(--page-danger)]" role="alert"></div>
                <div id="images-error" class="mt-1 text-sm text-[var(--page-danger)]" role="alert">
                    @foreach ($imageErrors as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col gap-3 border-t border-[var(--page-border)] pt-5 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('my-posts') }}" class="rounded-xl border border-[var(--page-border)] px-5 py-3 text-center font-semibold text-[var(--page-text)] hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                    {{ __('ui.my_posts') }}
                </a>
                <button type="submit" class="rounded-xl bg-[var(--page-accent)] px-6 py-3 font-bold text-[var(--page-accent-contrast)] transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                    {{ __('ui.submit_post') }}
                </button>
            </div>
        </form>
    </section>

    <script>
        (() => {
            const caption = document.getElementById('caption');
            const captionCount = document.getElementById('caption-count');
            const picker = document.getElementById('images');
            const countHint = document.getElementById('images-count');
            const preview = document.getElementById('image-preview');
            const clientError = document.getElementById('client-file-error');
            const maxImages = {{ $maxImages }};
            const maxBytes = {{ (int) config('souq.posts.max_image_kb') * 1024 }};
            const maxSizeMb = {{ $maxImageSizeMb }};
            const objectUrls = [];

            const updateCaptionCount = () => {
                captionCount.textContent = `${Array.from(caption.value).length} / 2000`;
            };

            caption.addEventListener('input', updateCaptionCount);
            updateCaptionCount();

            picker.addEventListener('change', () => {
                objectUrls.forEach((url) => URL.revokeObjectURL(url));
                objectUrls.length = 0;
                preview.replaceChildren();
                clientError.textContent = '';

                const files = Array.from(picker.files || []);
                countHint.textContent = @json(__('ui.post_count_hint', ['count' => ':count', 'max' => $maxImages])).replace(':count', String(files.length));

                if (files.length > maxImages) {
                    clientError.textContent = @json(__('validation.posts.images_max', ['max' => $maxImages]));
                } else if (files.some((file) => file.size > maxBytes)) {
                    clientError.textContent = @json(__('validation.posts.image_size', ['max' => (int) config('souq.posts.max_image_kb')]));
                }

                files.slice(0, maxImages).forEach((file) => {
                    const url = URL.createObjectURL(file);
                    objectUrls.push(url);

                    const item = document.createElement('div');
                    item.className = 'overflow-hidden rounded-xl border border-[var(--page-border)] bg-[var(--page-surface-soft)]';

                    if (file.type.startsWith('image/')) {
                        const image = document.createElement('img');
                        image.src = url;
                        image.alt = file.name;
                        image.className = 'aspect-square w-full object-cover';
                        item.append(image);
                    }

                    const label = document.createElement('p');
                    label.className = 'truncate px-2 py-2 text-xs text-[var(--page-text-muted)]';
                    label.textContent = `${file.name} · ${(file.size / 1024 / 1024).toFixed(1)} MB`;
                    item.append(label);
                    preview.append(item);
                });
            });
        })();
    </script>
@endsection
