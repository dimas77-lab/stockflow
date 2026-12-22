<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'format' => ['required', 'string', 'in:csv,xlsx'],
        ];
    }
}
