<?php

namespace App\Http\Requests;

use App\Enums\DeliveryMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $method = fn () => DeliveryMethod::tryFrom((string) $this->input('delivery'));
        $national = fn () => $method() === DeliveryMethod::Nacional;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            // El costo y si se puede pagar en línea lo decide CheckoutService
            'delivery' => ['required', Rule::enum(DeliveryMethod::class)],
            'pickup_branch_id' => [
                Rule::requiredIf(fn () => $method() === DeliveryMethod::Recoger),
                'nullable', 'integer',
                Rule::exists('branches', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'shipping_address' => [Rule::requiredIf(fn () => (bool) $method()?->needsAddress()), 'nullable', 'string', 'max:500'],
            'shipping_city' => [Rule::requiredIf(fn () => (bool) $method()?->needsAddress()), 'nullable', 'string', 'max:100'],
            'shipping_state' => [Rule::requiredIf($national), 'nullable', 'string', 'max:100'],
            // Con el CP se sabe si el domicilio está en La Laguna
            'shipping_postal_code' => [Rule::requiredIf(fn () => (bool) $method()?->needsAddress()), 'nullable', 'digits:5'],
            'required_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'privacy_accepted' => ['accepted'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.scent' => ['required', 'string', 'max:100'],
            'items.*.size' => ['nullable', 'string', 'max:100'],
            'items.*.option' => ['nullable', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo',
            'phone' => 'teléfono',
            'delivery' => 'entrega',
            'pickup_branch_id' => 'local',
            'shipping_address' => 'dirección',
            'shipping_city' => 'ciudad',
            'shipping_state' => 'estado',
            'shipping_postal_code' => 'código postal',
            'required_date' => 'fecha requerida',
            'items' => 'carrito',
        ];
    }

    public function messages(): array
    {
        return [
            'privacy_accepted.accepted' => 'Debes aceptar los términos, la política de devoluciones y el aviso de privacidad para continuar.',
            'pickup_branch_id.required' => 'Elige el local donde vas a recoger.',
            'pickup_branch_id.exists' => 'Ese local ya no está disponible. Elige otro.',
        ];
    }
}
