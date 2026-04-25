<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminUserIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(User::availableStatuses())],
            'role' => ['nullable', 'string', 'max:100'],
            'account_type' => ['nullable', 'string', Rule::in(['all', 'admin', 'user'])],
            'sort' => ['nullable', 'string', Rule::in(['created_at', 'email', 'last_login_at', 'name', 'status'])],
            'direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ];
    }
}
