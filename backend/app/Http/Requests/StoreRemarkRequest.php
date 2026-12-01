<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRemarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'Lead' => ['required_without:lead_id', 'integer', 'exists:leads,id'],
            'lead_id' => ['required_without:Lead', 'integer', 'exists:leads,id'],
            'content' => ['required', 'string'],
            'type' => ['nullable', 'string', 'max:50'],
            'visibility' => ['nullable', 'string', 'max:50'],
        ];
    }
}
