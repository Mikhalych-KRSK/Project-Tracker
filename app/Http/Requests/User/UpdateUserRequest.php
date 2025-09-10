<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email',
            'password' => 'sometimes|string|min:8|confirmed',
            'avatar' => 'sometimes|image|mimes:jpg,jpeg,png|max:2048',
            'phone' => 'sometimes|string|max:20',
            'status' => 'sometimes|in:'.implode(',', array_column(UserStatus::cases(), 'value')),
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.string' => 'Имя должно быть строкой',
            'first_name.max' => 'Имя не должно превышать 255 символов',
            'last_name.string' => 'Фамилия должна быть строкой',
            'last_name.max' => 'Фамилия не должна превышать 255 символов',

            'email.email' => 'Неверный формат email',
            'email.unique' => 'Пользователь с таким email уже существует',

            'password.min' => 'Пароль должен быть минимум 8 символов',
            'password.confirmed' => 'Подтверждение пароля не совпадает',

            'avatar.image' => 'Аватар должен быть изображением',
            'avatar.max' => 'Аватар не должен превышать 2 МБ',

            'phone.string' => 'Телефон должен быть строкой',
            'phone.max' => 'Телефон не должен превышать 20 символов',

            'status.in' => 'Статус пользователя может быть только: '.implode(', ', array_column(UserStatus::cases(), 'value')),
        ];
    }
}
