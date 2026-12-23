<?php

namespace App\Http\Requests;

use App\Enums\EgyptGovernorate;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && ! $user->isBlocked();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'caption' => ['required', 'string', 'max:2000'],
            'governorate' => ['required', Rule::enum(EgyptGovernorate::class)],
            'images' => [
                'required',
                'array',
                'list',
                'min:1',
                'max:'.(int) config('souq.posts.max_images'),
            ],
            'images.*' => [
                'required',
                'file',
                'max:'.(int) config('souq.posts.max_image_kb'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'caption.required' => __('validation.posts.caption_required'),
            'caption.max' => __('validation.posts.caption_max'),
            'governorate.required' => __('ui.governorate_required'),
            'governorate.enum' => __('ui.governorate_invalid'),
            'images.required' => __('validation.posts.images_required'),
            'images.array' => __('validation.posts.images_array'),
            'images.list' => __('validation.posts.images_array'),
            'images.min' => __('validation.posts.images_min'),
            'images.max' => __('validation.posts.images_max', [
                'max' => (int) config('souq.posts.max_images'),
            ]),
            'images.*.file' => __('validation.posts.image_file'),
            'images.*.max' => __('validation.posts.image_size', [
                'max' => (int) config('souq.posts.max_image_kb'),
            ]),
        ];
    }

    protected function prepareForValidation(): void
    {
        $caption = $this->input('caption');

        if (! is_string($caption)) {
            return;
        }

        $caption = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $caption);

        $this->merge([
            'caption' => trim($caption ?? ''),
        ]);
    }
}
