<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('user');
        $targetId = $target instanceof User ? $target->id : $target;

        return [
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:120', Rule::unique('users', 'email')->ignore($targetId)],
            'phone' => ['required', 'string', 'max:20'],
            'role' => ['required', 'in:'.implode(',', array_keys(User::ROLES))],
            'password' => ['nullable', 'string', 'min:6', 'max:64'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
