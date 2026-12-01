<?php

namespace Tests\Feature\Checkout;

use App\Enums\StockMovementType;
use App\Mail\NewOrderAlert;
use App\Models\Branch;
use App\Models\Scent;
use App\Services\CheckoutService;
use App\Services\Inventory\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Qué vela hay en qué local: catálogo, producto, checkout y aviso a Hikari
class BranchAvailabilityTest extends TestCase
{
    use CatalogFixtures, RefreshDatabase;

    private Branch $otro;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->seedCatalog();
        $this->otro = Branch::create([
            'name' => 'Senderos', 'street' => 'Calzada', 'neighborhood' => 'Senderos',
            'city' => 'Torreón', 'state' => 'Coahuila', 'postal_code' => '27018', 'is_active' => true,
        ]);

        // Solo la vela pilar de vainilla, y solo en Hospital Ángeles
        app(StockService::class)->move($this->branch, $this->vela, Scent::firstWhere('name', 'Vainilla'), StockMovementType::Entrada, 3);
    }

    public function test_catalogo_filtra_por_local(): void
    {
        $this->get('/velas?local='.$this->branch->id)->assertInertia(fn ($page) => $page
            ->has('products', 1)
            ->where('products.0.id', $this->vela->id)
            ->where('filters.local', $this->branch->id)
            ->has('branches', 2));

        $this->get('/velas?local='.$this->otro->id)->assertInertia(fn ($page) => $page->has('products', 0));

        // Local inexistente: no filtra
        $this->get('/velas?local=999')->assertInertia(fn ($page) => $page->has('products', 2)->where('filters.local', null));
    }

    public function test_producto_dice_donde_hay_sin_dar_cantidades(): void
    {
        $this->get('/producto/vela-pilar')->assertInertia(fn ($page) => $page
            ->has('branches', 2)
            ->has('inStock', 1)
            ->where('inStock.0', ['product_id' => $this->vela->id, 'branch_id' => $this->branch->id, 'scent' => 'Vainilla', 'option' => '']));

        // Bajo pedido: sin disponibilidad por local
        $this->imperial->update(['tracks_stock' => false]);
        $this->get('/producto/luminaria')->assertInertia(fn ($page) => $page->where('inStock', null));
    }

    public function test_checkout_recibe_disponibilidad(): void
    {
        $this->get('/checkout')->assertInertia(fn ($page) => $page
            ->has('inStock', 1)
            ->where('stockedProductIds', [$this->vela->id, $this->imperial->id]));
    }

    public function test_aviso_marca_las_velas_que_hay_que_llevar(): void
    {
        config(['hikari.order_alert_emails' => ['ventas@example.com']]);
        $order = app(CheckoutService::class)->createOrder($this->checkoutData());

        // La vela pilar (2 de 3) sí está; la luminaria no
        $html = (new NewOrderAlert($order, 'https://example.com'))->render();
        $this->assertSame(2, substr_count($html, '⚠ Llevar al local'));
        $this->assertStringContainsString('1 vela no está', $html);

        // En el otro local faltan las dos
        $order->update(['pickup_branch_id' => $this->otro->id]);
        $html = (new NewOrderAlert($order->refresh(), 'https://example.com'))->render();
        $this->assertStringContainsString('2 velas no están', $html);
    }
}
