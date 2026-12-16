<?php

namespace App\Http\Requests;

use App\Rules\BdMobile;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Checked as typed (11 digits), then stored and looked up as +8801XXXXXXXXX. */
    protected function passedValidation(): void
    {
        $this->merge(['phone' => PhoneNumber::normalize($this->input('phone'))]);
    }

    public function rules(): array
    {
        return [
            'phone'    => ['required', 'string', new BdMobile],
            'password' => ['required', 'string', 'max:100'],
        ];
    }
}
