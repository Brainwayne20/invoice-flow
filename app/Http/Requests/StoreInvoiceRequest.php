<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            // 🧑 Client validation
            'client_id' => [
                'required',
                'integer',
                'exists:clients,id',
            ],

            // 📦 Items
            'items' => ['required', 'array', 'min:1'],

            'items.*.description' => [
                'required',
                'string',
                'max:255'
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'min:1',
                'max:999999'
            ],

            'items.*.unit_price' => [
                'required',
                'numeric',
                'min:0',
                'max:999999999'
            ],

            // 💰 Optional
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * 🛡 SaaS SAFETY LAYER (IMPORTANT)
     * Prevents cross-company client access
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {

            $company = auth()->user()->company();

            if (!$company) {
                $validator->errors()->add('company', 'No company found for user.');
                return;
            }

            $clientExists = $company->clients()
                ->where('id', $this->client_id)
                ->exists();

            if (!$clientExists) {
                $validator->errors()->add(
                    'client_id',
                    'Selected client does not belong to your company.'
                );
            }
        });
    }
}