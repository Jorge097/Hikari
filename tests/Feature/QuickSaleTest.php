<?php

namespace Tests\Feature;

use App\Enums\OrderOrigin;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Filament\Admin\Pages\VentaRapida;
use App\Models\Order;
use App\Models\SalesEvent;
use App\Models\Scent;
use App\Models\Stock;
use App\Models\User;
use App\Services\QuickSaleService;
use App\Services\Reports\SalesReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Checkout\CatalogFixtures;
use Tests\TestCase;

class QuickSaleTest extends TestCase
{
    use CatalogFixtures, RefreshDatabase;

    private QuickSaleService $sales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();
        $this->sales = app(QuickSaleService::class);
        config(['app.admin_emails' => ['admin@hikari.test']]);
    }

    private function line(int $quantity = 1, ?string $size = null, ?int $productId = null): array
    {
        return ['product_id' => $productId ?? $this->vela->id, 'scent' => 'Vainilla', 'size' => $size, 'quantity' => $quantity];
    }

    public function test_venta_queda_pagada_entregada_y_en_el_reporte(): void
    {
        Mail::fake();
        $event = $this->sales->open('Bazar Navidad');

        $order = $this->sales->sell($event, [$this->line(2), $this->line(1, 'Grande', $this->imperial->id)], PaymentMethod::Tarjeta, '123456');

        $this->assertSame(OrderOrigin::Bazar, $order->origin);
        $this->assertSame(OrderStatus::Entregado, $order->status);
        $this->assertSame(123000, $order->total_cents);
        $this->assertSame(0, $order->shipping_cents);
        $this->assertNotNull($order->paid_at);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame($event->id, $order->sales_event_id);
        $this->assertSame('123456', $order->payments->sole()->reference);
        $this->assertTrue($order->isFullyPaid());
        Mail::assertNothingQueued();

        // Entra al reporte mensual del contador
        $rows = SalesReport::rows(SalesReport::paidBetween(now()->startOfMonth()->toImmutable(), now()->endOfMonth()->toImmutable()));
        $this->assertSame('Bazar', $rows->sole()['origin']);
        $this->assertSame('Bazar', $rows->sole()['delivery']);
        $this->assertSame(3, $rows->sole()['pieces']);
        $this->assertSame('2× Vela pilar; 1× Luminaria', $rows->sole()['products']);
        $this->assertSame('Tarjeta', $rows->sole()['payment_method']);
    }

    public function test_no_descuenta_existencias(): void
    {
        $this->assertSame(0, Stock::count());

        $event = $this->sales->open('Bazar');
        $this->sales->sell($event, [$this->line(3)], PaymentMethod::Efectivo);

        $this->assertSame(0, Stock::count());
    }

    public function test_precio_siempre_del_catalogo_y_aroma_valido(): void
    {
        $event = $this->sales->open('Bazar');

        $this->expectException(ValidationException::class);
        $this->sales->sell($event, [['product_id' => $this->vela->id, 'scent' => 'Lavanda', 'size' => null, 'quantity' => 1]], PaymentMethod::Efectivo);
    }

    public function test_un_solo_evento_abierto_y_cerrado_no_vende(): void
    {
        $event = $this->sales->open('Bazar');

        try {
            $this->sales->open('Otro');
            $this->fail('Abrió dos eventos');
        } catch (ValidationException) {
        }

        $this->sales->close($event);

        $this->expectException(ValidationException::class);
        $this->sales->sell($event->refresh(), [$this->line()], PaymentMethod::Efectivo);
    }

    public function test_anular_venta_la_saca_del_resumen_y_del_reporte(): void
    {
        $event = $this->sales->open('Bazar');
        $keep = $this->sales->sell($event, [$this->line(2)], PaymentMethod::Efectivo);
        $voided = $this->sales->sell($event, [$this->line(1)], PaymentMethod::Tarjeta);
        $this->sales->sell($event, [$this->line(1)], PaymentMethod::Tarjeta);

        $this->sales->void($voided);

        $summary = $this->sales->summary($event);
        $this->assertSame(2, $summary['sales']);
        $this->assertSame(1, $summary['voided']);
        $this->assertSame(87000, $summary['total_cents']);
        $this->assertSame(3, $summary['pieces']);
        $this->assertSame(['count' => 1, 'cents' => 58000], $summary['by_method']['Efectivo']);
        $this->assertSame(['count' => 1, 'cents' => 29000], $summary['by_method']['Tarjeta']);
        $this->assertSame(3, $summary['items']['Vela pilar · Vainilla · 250g']['quantity']);

        $this->assertSame(OrderStatus::Cancelado, $voided->refresh()->status);
        $this->assertNull($voided->paid_at);
        $this->assertSame(2, SalesReport::paidBetween(now()->startOfMonth()->toImmutable(), now()->endOfMonth()->toImmutable())->count());
        $this->assertSame(OrderStatus::Entregado, $keep->refresh()->status);

        // Con el evento cerrado ya no se anula
        $this->sales->close($event);
        $this->expectException(ValidationException::class);
        $this->sales->void($keep->refresh());
    }

    public function test_pagina_flujo_completo_como_en_el_bazar(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'admin@hikari.test']));

        $page = Livewire::test(VentaRapida::class)
            ->assertSee('Abrir evento')
            ->set('eventName', 'Bazar Navidad')
            ->call('openEvent')
            ->assertSee('Bazar Navidad')
            ->assertSee('Vela pilar');

        // Sin aroma no agrega
        $page->call('pick', $this->vela->id)
            ->call('addToCart')
            ->assertHasErrors('pickScent')
            ->set('pickScent', 'Vainilla')
            ->call('addToCart')
            ->call('pick', $this->vela->id)
            ->call('addToCart') // recuerda el aroma: suma a la misma línea
            ->call('pick', $this->imperial->id)
            ->set('pickSize', 'Grande')
            ->call('addToCart')
            ->assertSet('totalCents', 123000)
            ->set('method', 'tarjeta')
            ->call('charge')
            ->assertSet('cart', [])
            ->assertSee('HK-001');

        $order = Order::sole();
        $this->assertSame(123000, $order->total_cents);
        $this->assertSame(2, $order->items->firstWhere('product_name', 'Vela pilar')->quantity);
        $this->assertSame(65000, $order->items->firstWhere('product_name', 'Luminaria')->unit_price_cents);

        $page->call('closeEvent')
            ->assertSee('Evento cerrado')
            ->assertSee('$1,230.00')
            ->assertSee('Terminal');

        $this->assertFalse(SalesEvent::sole()->isOpen());
    }

    public function test_contador_no_entra_a_la_caja(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Contador]));

        $this->get('/panel_hikari/venta-rapida')->assertForbidden();
    }

    public function test_pagina_carga_para_admin(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'admin@hikari.test']));

        $this->get('/panel_hikari/venta-rapida')->assertOk()->assertSee('Abrir evento');
    }

    public function test_selector_queda_abierto_para_varios_aromas(): void
    {
        Scent::create(['name' => 'Canela', 'is_active' => true]);
        $this->actingAs(User::factory()->create(['email' => 'admin@hikari.test']));

        Livewire::test(VentaRapida::class)
            ->set('eventName', 'Bazar')
            ->call('openEvent')
            ->call('pick', $this->vela->id)
            ->set('pickScent', 'Vainilla')
            ->call('addToCart')
            ->assertSet('pickingId', $this->vela->id)
            ->set('pickScent', 'Canela')
            ->call('addToCart')
            ->assertSee('Vainilla ×1, Canela ×1')
            ->assertSee('Listo')
            ->call('cancelPick')
            ->assertSet('pickingId', null)
            ->assertCount('cart', 2);
    }
}
