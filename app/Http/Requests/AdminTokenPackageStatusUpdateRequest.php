<?php

namespace App\Http\Requests;

use App\Models\TokenPackage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminTokenPackageStatusUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(TokenPackage::availableStatuses())],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }
}
