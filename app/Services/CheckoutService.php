<?php

namespace App\Services;

use App\Enums\DeliveryMethod;
use App\Enums\OrderOrigin;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    // Crea el pedido web con precios del catálogo (nunca del navegador)
    public function createOrder(array $data): Order
    {
        $items = $this->resolveItems($data['items']);
        $method = $this->deliveryMethod($data);
        $subtotal = (int) collect($items)->sum(fn ($item) => $item['unit_price_cents'] * $item['quantity']);
        $shipping = $method->shippingCents($subtotal);

        // Sin tarifa configurada nunca se cobra $0: se cotiza por WhatsApp
        if ($shipping === null) {
            $this->fail('delivery', "{$method->getLabel()} todavía no se puede pagar en línea. Escríbenos por WhatsApp para cotizarlo.");
        }

        $address = $method->needsAddress();

        return DB::transaction(function () use ($data, $items, $method, $shipping, $address) {
            // Cliente existente: no se cambia su ficha (cualquiera puede escribir un correo ajeno)
            $customer = Customer::firstOrNew(['email' => strtolower($data['email'])]);
            $customer->name = $customer->name ?: $data['name'];
            $customer->phone = $customer->phone ?: $data['phone'];
            $customer->save();

            $order = $customer->orders()->create([
                'origin' => OrderOrigin::Web,
                'currency' => 'MXN',
                'delivery_method' => $method,
                'pickup_branch_id' => $method === DeliveryMethod::Recoger ? $data['pickup_branch_id'] : null,
                'shipping_cents' => $shipping,
                'shipping_name' => $data['name'],
                'shipping_phone' => $data['phone'],
                'shipping_address' => $address ? $data['shipping_address'] : null,
                'shipping_city' => $address ? $data['shipping_city'] : null,
                'shipping_state' => $address ? ($data['shipping_state'] ?? null) : null,
                'shipping_postal_code' => $address ? ($data['shipping_postal_code'] ?? null) : null,
                'required_date' => $data['required_date'] ?? null,
                'privacy_accepted_at' => now(),
                'privacy_version' => config('hikari.privacy.version'),
                'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            ]);

            $order->items()->createMany($items);
            $order->recalculateTotals();

            return $order->refresh();
        });
    }

    // Domicilio con CP fuera de La Laguna se registra como envío nacional
    public function deliveryMethod(array $data): DeliveryMethod
    {
        $method = DeliveryMethod::from($data['delivery']);

        return $method === DeliveryMethod::Domicilio && ! DeliveryMethod::isLocalPostalCode($data['shipping_postal_code'] ?? null)
            ? DeliveryMethod::Nacional
            : $method;
    }

    // Partidas con precios del catálogo; también la usa la venta rápida
    public function resolveItems(array $input): array
    {
        $products = Product::with(['category', 'scents', 'colors'])
            ->whereIn('id', collect($input)->pluck('product_id'))
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->get()
            ->keyBy('id');

        $sizes = Size::pluck('name');

        return collect($input)->map(function ($item, $i) use ($products, $sizes) {
            $product = $products->get($item['product_id']);

            if (! $product) {
                $this->fail("items.$i.product_id", 'Un producto ya no está disponible. Quítalo del carrito.');
            }

            // Aromas del producto (o todos los activos)
            if (! $product->availableScents()->contains($item['scent'])) {
                $this->fail("items.$i.scent", "El aroma de {$product->name} ya no está disponible.");
            }

            // Tamaño elegido solo en Luminaria Imperial; en el resto, el del producto
            $size = $product->hasSizeOptions() ? ($item['size'] ?? null) : $product->size;

            if ($product->hasSizeOptions() && ! $sizes->contains($size)) {
                $this->fail("items.$i.size", "Elige un tamaño válido para {$product->name}.");
            }

            // Color o etiqueta, si el producto la tiene
            $option = $product->hasOption() ? ($item['option'] ?? null) : null;

            if ($product->hasOption() && ! in_array($option, $product->optionValues(), true)) {
                $this->fail("items.$i.option", 'Elige '.mb_strtolower($product->optionName())." para {$product->name}.");
            }

            return [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'scent' => $item['scent'],
                'size' => $size,
                'option' => $option,
                'option_label' => $option !== null ? $product->optionName() : null,
                'quantity' => (int) $item['quantity'],
                'unit_price_cents' => $product->unitPriceCents($size),
            ];
        })->all();
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
