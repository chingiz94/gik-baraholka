<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public const INVALID = 'Неверный логин или пароль';

    public function rules(): array
    {
        return ['login' => ['required', 'string', 'max:255'], 'password' => ['required', 'string', 'max:4096']];
    }

    public function messages(): array
    {
        return ['login.*' => self::INVALID, 'password.*' => self::INVALID];
    }
}
