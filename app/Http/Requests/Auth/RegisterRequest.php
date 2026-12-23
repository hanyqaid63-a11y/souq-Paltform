<?php

namespace App\Http\Requests\Auth;

use App\Enums\EgyptGovernorate;
use App\Support\AccessLogClientSignals;
use App\Support\EgyptianMobileNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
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
            $normalized['whatsapp_number'] = is_string($phone)
                ? EgyptianMobileNumber::normalize($phone)
                : $phone;
        } elseif (is_string($whatsappNumber)) {
            $normalized['whatsapp_number'] = EgyptianMobileNumber::normalize($whatsappNumber);
        }

        $this->merge([
            ...$normalized,
            ...AccessLogClientSignals::sanitizeRequestInput($this->all()),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('admins', 'email'),
            ],
            'phone' => [
                'required',
                'string',
                'regex:'.EgyptianMobileNumber::validationPattern(),
                Rule::unique('users', 'phone'),
            ],
            'whatsapp_number' => [
                Rule::requiredIf(! $this->boolean('whatsapp_same_as_phone')),
                'string',
                'regex:'.EgyptianMobileNumber::validationPattern(),
            ],
            'whatsapp_same_as_phone' => ['sometimes', 'boolean'],
            'address' => ['nullable', 'string', 'max:500'],
            'governorate' => ['required', Rule::enum(EgyptGovernorate::class)],
            'password' => ['bail', 'required', 'string', 'not_regex:/\x00/', 'max:255', 'confirmed', Password::defaults()],
            'terms_consent' => ['accepted'],
            ...AccessLogClientSignals::validationRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'terms_consent.accepted' => 'يجب الموافقة على الشروط والأحكام وسياسة الخصوصية لإنشاء الحساب.',
        ];
    }
}
