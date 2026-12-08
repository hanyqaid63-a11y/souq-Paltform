<?php

namespace App\Http\Requests;

use App\Enums\EgyptGovernorate;
use App\Support\EgyptianMobileNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');
        $whatsappNumber = $this->input('whatsapp_number');
        $normalized = [];

        if (is_string($phone)) {
            $normalized['phone'] = EgyptianMobileNumber::normalize($phone);
        }

        if ($this->boolean('whatsapp_same_as_phone')) {
            $normalized['whatsapp_number'] = $normalized['phone'] ?? $phone;
        } elseif (is_string($whatsappNumber)) {
            $normalized['whatsapp_number'] = EgyptianMobileNumber::normalize($whatsappNumber);
        }

        $this->merge($normalized);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $email = $this->input('email');
        $emailIsChanging = ! is_string($email) || $email !== $this->user()->email;
        $userId = $this->user()->getAuthIdentifier();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
                Rule::unique('admins', 'email'),
            ],
            'email_current_password' => [
                'bail',
                Rule::requiredIf($emailIsChanging),
                'nullable',
                'string',
                'max:255',
                'current_password',
            ],
            'phone' => [
                'required',
                'string',
                'regex:'.EgyptianMobileNumber::validationPattern(),
                Rule::unique('users', 'phone')->ignore($userId),
            ],
            'whatsapp_number' => [
                Rule::requiredIf(! $this->boolean('whatsapp_same_as_phone')),
                'string',
                'regex:'.EgyptianMobileNumber::validationPattern(),
            ],
            'whatsapp_same_as_phone' => ['sometimes', 'boolean'],
            'address' => ['nullable', 'string', 'max:500'],
            'governorate' => ['required', Rule::enum(EgyptGovernorate::class)],
            'bio' => ['nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email_current_password.required' => __('ui.email_password_required'),
        ];
    }
}
