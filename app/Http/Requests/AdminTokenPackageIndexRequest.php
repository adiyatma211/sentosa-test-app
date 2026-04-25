<?php

namespace App\Http\Requests;

use App\Models\TokenPackage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminTokenPackageIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(TokenPackage::availableStatuses())],
            'sort' => ['nullable', 'string', Rule::in(['updated_at', 'created_at', 'name', 'code', 'token_amount', 'price_amount', 'display_order', 'status'])],
            'direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ];
    }
}
