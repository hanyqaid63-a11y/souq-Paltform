@props(['imageUrl'])

@if ($imageUrl)
    <img src="{{ $imageUrl }}" alt="" class="size-full object-cover">
@else
    <span aria-hidden="true">{{ __('ui.brand') }}</span>
@endif
