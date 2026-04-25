<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class AdminTokenPackageUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'description' => filled($this->input('description')) ? trim((string) $this->input('description')) : null,
            'name' => trim((string) $this->input('name')),
            'price_currency' => Str::upper(trim((string) $this->input('price_currency', 'IDR'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'token_amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'price_amount' => ['required', 'integer', 'min:1', 'max:2000000000'],
            'price_currency' => ['required', 'string', 'size:3', 'alpha'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
