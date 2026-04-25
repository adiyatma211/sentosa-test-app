<?php

namespace App\Http\Requests;

use App\Models\TokenPackage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminTokenPackageStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Str::upper(trim((string) $this->input('code'))),
            'description' => filled($this->input('description')) ? trim((string) $this->input('description')) : null,
            'name' => trim((string) $this->input('name')),
            'price_currency' => Str::upper(trim((string) $this->input('price_currency', 'IDR'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/', Rule::unique('token_packages', 'code')],
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'token_amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'price_amount' => ['required', 'integer', 'min:1', 'max:2000000000'],
            'price_currency' => ['required', 'string', 'size:3', 'alpha'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'status' => ['required', 'string', Rule::in(TokenPackage::creatableStatuses())],
        ];
    }
}
