<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class UpdateProfileImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function imageField(): string
    {
        return $this->routeIs('profile.avatar.store') ? 'avatar' : 'cover';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $field = $this->imageField();
        $type = $field === 'avatar' ? 'avatar' : 'cover';

        return [
            $field => [
                'required',
                'file',
                'mimetypes:image/webp',
                'max:'.(int) config("souq.profile_image.{$type}_max_kb"),
            ],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $field = $this->imageField();

                if ($validator->errors()->has($field)) {
                    return;
                }

                $files = $this->allFiles();

                if (count($files) !== 1 || ! array_key_exists($field, $files)) {
                    $validator->errors()->add($field, __('validation.profile_image.single'));

                    return;
                }

                $file = $this->file($field);

                if (! $file instanceof UploadedFile || ! $file->isValid()) {
                    return;
                }

                if ($file->getMimeType() !== 'image/webp') {
                    $validator->errors()->add($field, __('validation.profile_image.webp'));

                    return;
                }

                $image = @getimagesize($file->getRealPath());

                if ($image === false || ($image[2] ?? null) !== IMAGETYPE_WEBP) {
                    $validator->errors()->add($field, __('validation.profile_image.webp'));

                    return;
                }

                $width = (int) $image[0];
                $height = (int) $image[1];
                $maximumDimension = (int) config('souq.profile_image.max_dimension_px');
                $minimumWidth = $field === 'avatar'
                    ? (int) config('souq.profile_image.avatar_min_px')
                    : (int) config('souq.profile_image.cover_min_width_px');
                $minimumHeight = $field === 'avatar'
                    ? (int) config('souq.profile_image.avatar_min_px')
                    : 1;

                if (
                    $width < $minimumWidth
                    || $height < $minimumHeight
                    || $width > $maximumDimension
                    || $height > $maximumDimension
                ) {
                    $validator->errors()->add($field, __('validation.profile_image.dimensions', [
                        'max' => $maximumDimension,
                    ]));

                    return;
                }

                $decodedImage = @imagecreatefromwebp($file->getRealPath());

                if (! $decodedImage instanceof \GdImage) {
                    $validator->errors()->add($field, __('validation.profile_image.webp'));

                    return;
                }

                imagedestroy($decodedImage);
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $field = $this->imageField();
        $type = $field === 'avatar' ? 'avatar' : 'cover';

        return [
            "{$field}.required" => __('validation.profile_image.required'),
            "{$field}.file" => __('validation.file', ['attribute' => __('validation.attributes.'.$field)]),
            "{$field}.mimetypes" => __('validation.profile_image.webp'),
            "{$field}.max" => __('validation.profile_image.size', [
                'max' => (int) config("souq.profile_image.{$type}_max_kb"),
            ]),
        ];
    }
}
