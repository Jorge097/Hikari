<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Filament\Admin\Pages\VentaRapida;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Scent;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\QuickSaleService;
use Database\Seeders\NutcrackerCollectionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;
use Tests\Feature\Checkout\CatalogFixtures;
use Tests\TestCase;

class ProductOptionsTest extends TestCase
{
    use CatalogFixtures, RefreshDatabase;

    private Product $pino;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();
        $coleccion = Category::create(['name' => 'Nutcracker', 'slug' => 'nutcracker', 'description' => '-', 'is_active' => true]);
        $this->pino = Product::create([
            'category_id' => $coleccion->id, 'name' => 'Pino', 'slug' => 'pino', 'description' => '-',
            'price' => '220.00', 'is_active' => true, 'option_label' => 'Color', 'option_values' => ['Blanco', 'Verde'],
        ]);
        $this->pino->scents()->attach(Scent::create(['name' => 'Canela', 'is_active' => true]));
    }

    private function item(array $overrides = []): array
    {
        return array_merge(['product_id' => $this->pino->id, 'scent' => 'Canela', 'size' => null, 'option' => 'Verde', 'quantity' => 1], $overrides);
    }

    private function resolveFails(array $item, string $key): void
    {
        try {
            app(CheckoutService::class)->resolveItems([$item]);
            $this->fail('Debió rechazarse');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
        }
    }

    public function test_guarda_la_opcion_elegida(): void
    {
        $line = app(CheckoutService::class)->resolveItems([$this->item()])[0];

        $this->assertSame('Verde', $line['option']);
        $this->assertSame(22000, $line['unit_price_cents']);
    }

    public function test_exige_una_opcion_valida(): void
    {
        $this->resolveFails($this->item(['option' => null]), 'items.0.option');
        $this->resolveFails($this->item(['option' => 'Morado']), 'items.0.option');
    }

    public function test_solo_acepta_los_aromas_del_producto(): void
    {
        // Vainilla es global, pero el pino tiene sus propios aromas
        $this->resolveFails($this->item(['scent' => 'Vainilla']), 'items.0.scent');

        // Sin aromas propios se ofrecen todos los activos
        $line = app(CheckoutService::class)->resolveItems([['product_id' => $this->vela->id, 'scent' => 'Vainilla', 'size' => null, 'quantity' => 1]])[0];
        $this->assertNull($line['option']);
    }

    public function test_ficha_publica_muestra_opcion_y_aromas(): void
    {
        $this->get(route('products.show', 'pino'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('option.label', 'Color')
                ->where('option.values', ['Blanco', 'Verde'])
                ->where('scents', [['id' => 'Canela', 'name' => 'Canela']]));

        $this->get(route('products.show', 'vela-pilar'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('option', null)->has('scents', 2));
    }

    public function test_venta_rapida_pide_el_color(): void
    {
        config(['app.admin_emails' => ['admin@hikari.test']]);
        $this->actingAs(User::factory()->create(['email' => 'admin@hikari.test']));
        app(QuickSaleService::class)->open('Bazar');

        Livewire::test(VentaRapida::class)
            ->call('pick', $this->pino->id)
            ->set('pickScent', 'Canela')
            ->call('addToCart')
            ->assertHasErrors('pickOption')
            ->set('pickOption', 'Blanco')
            ->call('addToCart')
            ->assertHasNoErrors()
            ->set('method', PaymentMethod::Efectivo->value)
            ->call('charge');

        $item = Order::sole()->items->sole();
        $this->assertSame('Blanco', $item->option);
        $this->assertSame('Canela', $item->scent);
    }

    public function test_seeder_de_la_coleccion_es_idempotente(): void
    {
        Storage::fake('public');

        $this->seed(NutcrackerCollectionSeeder::class);
        $this->seed(NutcrackerCollectionSeeder::class);

        $products = Product::whereHas('category', fn ($q) => $q->where('slug', NutcrackerCollectionSeeder::CATEGORY))->get();
        $this->assertCount(count(NutcrackerCollectionSeeder::products()), $products);
        $this->assertSame(1, Scent::where('name', 'Canela')->count());

        $pino = $products->firstWhere('slug', 'nutcracker-pino-grande');
        $this->assertTrue($pino->hasOption());
        $this->assertCount(9, $pino->availableScents());
        Storage::disk('public')->assertExists($pino->image);
    }
}
