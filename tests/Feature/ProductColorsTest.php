<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\Colors\Pages\ListColors;
use App\Mail\NewOrderAlert;
use App\Mail\OrderConfirmation;
use App\Models\Color;
use App\Models\Product;
use App\Models\Scent;
use App\Models\User;
use App\Services\CheckoutService;
use Database\Seeders\NutcrackerCollectionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;
use Tests\Feature\Checkout\CatalogFixtures;
use Tests\TestCase;

class ProductColorsTest extends TestCase
{
    use CatalogFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();
        Color::create(['name' => 'Rosa', 'is_active' => true]);
        Color::create(['name' => 'Blanco', 'is_active' => true]);
        Color::create(['name' => 'Gris', 'is_active' => false]);
    }

    private function item(array $overrides = []): array
    {
        return array_merge(['product_id' => $this->vela->id, 'scent' => 'Vainilla', 'size' => null, 'option' => 'Rosa', 'quantity' => 1], $overrides);
    }

    public function test_sin_colores_propios_ofrece_todos_los_activos(): void
    {
        $this->assertSame('Color', $this->vela->optionName());
        $this->assertSame(['Blanco', 'Rosa'], $this->vela->optionValues());
    }

    public function test_colores_propios_limitan_la_lista(): void
    {
        $this->vela->colors()->attach(Color::where('name', 'Rosa')->value('id'));

        $this->assertSame(['Rosa'], $this->vela->refresh()->optionValues());
        $this->get(route('products.show', 'vela-pilar'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('option.label', 'Color')
                ->where('option.values', ['Rosa']));
    }

    public function test_otra_opcion_va_en_lugar_del_color(): void
    {
        $this->vela->update(['option_label' => 'Etiqueta', 'option_values' => ['Diseño 1', 'Diseño 2']]);

        $this->assertSame('Etiqueta', $this->vela->optionName());
        $this->assertSame(['Diseño 1', 'Diseño 2'], $this->vela->optionValues());
    }

    public function test_checkout_exige_color_y_lo_guarda(): void
    {
        foreach ([null, 'Gris', 'Morado'] as $invalid) {
            try {
                app(CheckoutService::class)->resolveItems([$this->item(['option' => $invalid])]);
                $this->fail("Debió rechazar {$invalid}");
            } catch (ValidationException $e) {
                $this->assertStringContainsString('Elige color', $e->errors()['items.0.option'][0]);
            }
        }

        $line = app(CheckoutService::class)->resolveItems([$this->item()])[0];
        $this->assertSame('Rosa', $line['option']);
        $this->assertSame('Color', $line['option_label']);
    }

    public function test_correos_muestran_el_color(): void
    {
        $order = app(CheckoutService::class)->createOrder($this->checkoutData([
            'items' => [['product_id' => $this->vela->id, 'scent' => 'Vainilla', 'option' => 'Rosa', 'quantity' => 2]],
        ]));
        $item = $order->items->sole();

        $this->assertSame('Aroma: Vainilla · Color: Rosa · Tamaño: 250g', $item->details());
        $this->assertStringContainsString('Aroma: Vainilla · Color: Rosa', (new NewOrderAlert($order, 'https://example.com'))->render());
        $this->assertStringContainsString('Aroma: Vainilla · Color: Rosa', (new OrderConfirmation($order))->render());
    }

    public function test_panel_lista_colores(): void
    {
        config(['app.admin_emails' => ['admin@hikari.test']]);
        $this->actingAs(User::factory()->create(['email' => 'admin@hikari.test']));

        Livewire::test(ListColors::class)
            ->assertCanSeeTableRecords(Color::all())
            ->assertSuccessful();
    }

    public function test_seeder_asigna_colores_del_catalogo(): void
    {
        Storage::fake('public');
        Scent::create(['name' => 'Canela', 'is_active' => true]);

        $this->seed(NutcrackerCollectionSeeder::class);

        $pino = Product::where('slug', 'nutcracker-pino-grande')->sole();
        $this->assertNull($pino->option_label);
        $this->assertSame(['Blanco', 'Rosa', 'Verde'], $pino->optionValues());
        $this->assertSame('Etiqueta', Product::where('slug', 'nutcracker-vela-cera-de-soya')->sole()->optionName());
    }
}
