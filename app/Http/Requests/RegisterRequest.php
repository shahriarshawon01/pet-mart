<?php

namespace App\Http\Requests;

use App\Rules\BdMobile;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('name')) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }
    }

    /** Checked as typed (11 digits), then stored and looked up as +8801XXXXXXXXX. */
    protected function passedValidation(): void
    {
        $this->merge(['phone' => PhoneNumber::normalize($this->input('phone'))]);
    }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'min:2', 'max:100'],
            'phone'         => ['required', 'string', new BdMobile],
            'password'      => ['required', 'string', 'min:6', 'max:100'],
            'referral_code' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
        ];
    }
}
