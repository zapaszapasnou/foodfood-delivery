<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'Укажите имя.',
            'email.required'     => 'Укажите email.',
            'email.email'        => 'Некорректный формат email.',
            'email.unique'       => 'Пользователь с таким email уже существует.',
            'phone.required'     => 'Укажите телефон.',
            'password.required'  => 'Укажите пароль.',
            'password.min'       => 'Пароль должен содержать не менее :min символов.',
            'password.confirmed' => 'Подтверждение пароля не совпадает.',
        ];
    }
}
