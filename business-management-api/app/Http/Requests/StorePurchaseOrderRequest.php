<?php

namespace App\Http\Requests;

use App\Rules\CompanyRules;
use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', CompanyRules::exists('suppliers')],
            'currency_id' => 'nullable|exists:currencies,id',
            'order_date' => 'required|date',
            'expected_delivery_date' => 'nullable|date|after_or_equal:order_date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => ['required', CompanyRules::exists('products')],
            'items.*.quantity_ordered' => 'required|integer|min:1',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'shipping' => 'nullable|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Debe agregar al menos un producto',
            'items.*.product_id.required' => 'El producto es requerido',
            'items.*.quantity_ordered.required' => 'La cantidad es requerida',
            'items.*.unit_cost.required' => 'El costo unitario es requerido',
        ];
    }
}