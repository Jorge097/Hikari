<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderOrigin;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Filament\Admin\Resources\Orders\Pages\EditOrder;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    private function order(int $paidCents = 0): Order
    {
        $order = Customer::factory()->create()->orders()->create();
        $order->items()->create(['product_name' => 'Vela', 'quantity' => 1, 'unit_price_cents' => 60000]);
        $order->recalculateTotals();

        if ($paidCents) {
            $order->payments()->create(['method' => PaymentMethod::Efectivo, 'status' => PaymentStatus::Completado, 'amount_cents' => $paidCents]);
        }

        return $order->refresh();
    }

    public function test_flujo_completo_hasta_entregado(): void
    {
        $order = $this->order(60000);
        $this->assertSame(OrderStatus::Pagado, $order->status);

        $order->update(['status' => OrderStatus::EnProduccion]);
        $order->update(['status' => OrderStatus::Enviado, 'tracking_number' => '7000000001']);
        $order->update(['status' => OrderStatus::Entregado]);

        $order->refresh();
        $this->assertSame(OrderStatus::Entregado, $order->status);
        $this->assertNotNull($order->shipped_at);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_recoger_en_sucursal(): void
    {
        $order = $this->order(60000);

        $order->update(['status' => OrderStatus::ListoParaRecoger]);
        $order->update(['status' => OrderStatus::Entregado]);

        $this->assertSame(OrderStatus::Entregado, $order->refresh()->status);
    }

    public function test_anticipo_pasa_a_produccion_pero_no_se_envia_sin_saldo(): void
    {
        $order = $this->order(30000);
        $this->assertSame(OrderStatus::AnticipoPagado, $order->status);

        $order->update(['status' => OrderStatus::EnProduccion]);

        $this->expectException(InvalidOrderTransition::class);
        $order->update(['status' => OrderStatus::Enviado, 'tracking_number' => '7000000001']);
    }

    public function test_enviado_exige_guia(): void
    {
        $order = $this->order(60000);
        $order->update(['status' => OrderStatus::EnProduccion]);

        $this->expectExceptionMessage('número de guía');
        $order->update(['status' => OrderStatus::Enviado]);
    }

    public function test_no_salta_estados(): void
    {
        $order = $this->order();

        $this->expectException(InvalidOrderTransition::class);
        $order->update(['status' => OrderStatus::Entregado]);
    }

    public function test_pagado_a_mano_exige_pago_completo(): void
    {
        $order = $this->order();

        $this->expectExceptionMessage('pagado completo');
        $order->update(['status' => OrderStatus::Pagado]);
    }

    public function test_cancelado_es_final(): void
    {
        $order = $this->order();
        $order->update(['status' => OrderStatus::Cancelado]);

        $this->expectException(InvalidOrderTransition::class);
        $order->update(['status' => OrderStatus::Pendiente]);
    }

    public function test_panel_solo_ofrece_estados_permitidos_y_valida(): void
    {
        config(['app.admin_emails' => ['admin@hikari.test']]);
        $this->actingAs(User::factory()->create(['email' => 'admin@hikari.test']));

        $order = $this->order(60000);
        $order->update(['status' => OrderStatus::EnProduccion]);

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->assertFormFieldExists('status', fn ($field) => array_keys($field->getOptions()) === ['en_produccion', 'listo_para_recoger', 'enviado'])
            ->fillForm(['status' => 'enviado', 'tracking_number' => null])
            ->call('save')
            ->assertHasFormErrors(['status']);

        $this->assertSame(OrderStatus::EnProduccion, $order->refresh()->status);

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm(['status' => 'enviado', 'tracking_number' => '7000000001'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(OrderStatus::Enviado, $order->refresh()->status);
    }

    public function test_whatsapp_se_entrega_y_se_cobra_despues(): void
    {
        $order = $this->order();
        $order->update(['origin' => OrderOrigin::Whatsapp]);

        $order->update(['status' => OrderStatus::Entregado]);
        $this->assertSame(OrderStatus::Entregado, $order->refresh()->status);
        $this->assertNull($order->paid_at);
        $this->assertSame(60000, $order->balanceCents());
        $this->assertTrue(Order::toCollect()->whereKey($order->id)->exists());

        // Abono y luego liquidación: sigue entregado y entra al reporte
        $order->payments()->create(['method' => PaymentMethod::Efectivo, 'status' => PaymentStatus::Completado, 'amount_cents' => 20000]);
        $this->assertNull($order->refresh()->paid_at);
        $this->assertSame(40000, $order->balanceCents());

        $order->payments()->create(['method' => PaymentMethod::Transferencia, 'status' => PaymentStatus::Completado, 'amount_cents' => 40000]);
        $order->refresh();
        $this->assertSame(OrderStatus::Entregado, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertFalse(Order::toCollect()->whereKey($order->id)->exists());
    }

    public function test_pedido_web_no_se_entrega_sin_pago(): void
    {
        $order = $this->order();

        $this->assertNotContains(OrderStatus::Entregado, $order->allowedTransitions());
        $this->expectException(InvalidOrderTransition::class);
        $order->update(['status' => OrderStatus::Entregado]);
    }

    public function test_whatsapp_no_se_envia_por_paqueteria_sin_pago(): void
    {
        $order = $this->order();
        $order->update(['origin' => OrderOrigin::Whatsapp, 'status' => OrderStatus::EnProduccion]);

        $this->assertNotNull($order->transitionError(OrderStatus::EnProduccion, OrderStatus::Enviado, '7000000001'));
    }
}
