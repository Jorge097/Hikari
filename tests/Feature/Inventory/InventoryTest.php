<?php

namespace Tests\Feature\Inventory;

use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Filament\Admin\Resources\Branches\Pages\CreateBranch;
use App\Filament\Admin\Resources\Branches\Pages\EditBranch;
use App\Filament\Admin\Resources\Branches\Pages\ListBranches;
use App\Filament\Admin\Resources\Branches\RelationManagers\StocksRelationManager;
use App\Filament\Admin\Resources\Products\Pages\ListProducts;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Scent;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Inventory\InsufficientStockException;
use App\Services\Inventory\StockService;
use Database\Seeders\BranchSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private StockService $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stock = app(StockService::class);
    }

    private function branch(string $name = 'Centro', array $attrs = []): Branch
    {
        return Branch::create(array_merge([
            'name' => $name, 'street' => 'Morelos', 'exterior_number' => '100', 'neighborhood' => 'Centro',
            'city' => 'Torreón', 'state' => 'Coahuila', 'postal_code' => '27000',
        ], $attrs));
    }

    private function product(string $name = 'Rosa', array $attrs = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'siempre'], ['name' => 'Siempre', 'description' => '-', 'is_active' => true]);

        return Product::create(array_merge([
            'category_id' => $category->id, 'name' => $name, 'slug' => str($name)->slug(), 'description' => '-', 'price' => 300,
        ], $attrs));
    }

    private function scent(string $name = 'Canela'): Scent
    {
        return Scent::firstOrCreate(['name' => $name], ['is_active' => true]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    public function test_entrada_y_salida_por_aroma_dejan_historial(): void
    {
        [$branch, $product, $canela, $fresa] = [$this->branch(), $this->product(), $this->scent('Canela'), $this->scent('Fresa')];

        $this->stock->move($branch, $product, $canela, StockMovementType::Entrada, 10, 'Llegó lote');
        $this->stock->move($branch, $product, $fresa, StockMovementType::Entrada, 4);
        $last = $this->stock->move($branch, $product, $canela, StockMovementType::Ajuste, -3, 'Rota');

        $this->assertSame(7, Stock::firstWhere(['scent_id' => $canela->id])->quantity);
        $this->assertSame(4, Stock::firstWhere(['scent_id' => $fresa->id])->quantity);
        $this->assertSame(7, $last->resulting_stock);
        $this->assertSame($canela->id, $last->scent_id);
        $this->assertSame(11, $product->availableStock());
    }

    public function test_no_permite_stock_negativo_y_no_cambia_nada(): void
    {
        [$branch, $product, $scent] = [$this->branch(), $this->product(), $this->scent()];
        $this->stock->move($branch, $product, $scent, StockMovementType::Entrada, 2);

        try {
            $this->stock->move($branch, $product, $scent, StockMovementType::SalidaVenta, -3);
            $this->fail('Debió rechazar la salida');
        } catch (InsufficientStockException $e) {
            $this->assertStringContainsString('Rosa (Canela) en Centro tiene 2', $e->getMessage());
        }

        $this->assertSame(2, $product->availableStock());
        $this->assertSame(1, StockMovement::count());
    }

    public function test_conteo_fisico_ajusta_la_diferencia(): void
    {
        [$branch, $product, $scent] = [$this->branch(), $this->product(), $this->scent()];
        $this->stock->move($branch, $product, $scent, StockMovementType::Entrada, 8);

        $movement = $this->stock->setCount($branch, $product, $scent, 5);

        $this->assertSame(-3, $movement->quantity);
        $this->assertSame(StockMovementType::Ajuste, $movement->type);
        $this->assertNull($this->stock->setCount($branch, $product, $scent, 5));
    }

    public function test_una_fila_por_sucursal_producto_y_aroma(): void
    {
        [$branch, $product] = [$this->branch(), $this->product()];
        Stock::create(['branch_id' => $branch->id, 'product_id' => $product->id, 'scent_id' => $this->scent('Canela')->id]);
        Stock::create(['branch_id' => $branch->id, 'product_id' => $product->id, 'scent_id' => $this->scent('Fresa')->id]);

        $this->expectException(QueryException::class);
        Stock::create(['branch_id' => $branch->id, 'product_id' => $product->id, 'scent_id' => $this->scent('Canela')->id]);
    }

    public function test_solo_una_sucursal_principal(): void
    {
        $a = $this->branch('Centro', ['is_main' => true]);
        $b = $this->branch('Norte', ['is_main' => true]);

        $this->assertFalse($a->refresh()->is_main);
        $this->assertTrue(Branch::main()->is($b));
    }

    public function test_disponible_suma_solo_sucursales_activas(): void
    {
        [$product, $scent] = [$this->product(), $this->scent()];
        $this->stock->move($this->branch('Centro'), $product, $scent, StockMovementType::Entrada, 3);
        $this->stock->move($this->branch('Bodega', ['is_active' => false]), $product, $scent, StockMovementType::Entrada, 50);
        $deleted = $this->branch('Cerrada');
        $this->stock->move($deleted, $product, $scent, StockMovementType::Entrada, 20);
        $deleted->delete();

        $this->assertSame(3, $product->availableStock());
    }

    // Baja = alguna combinación debajo de su mínimo; el mínimo propio manda
    public function test_existencias_bajas_por_combinacion_y_minimo_propio(): void
    {
        $branch = $this->branch();
        [$mucho, $pocoAroma, $minimoBajo] = [$this->product('Mucho'), $this->product('Un aroma bajo'), $this->product('Mínimo 2')];
        [$canela, $fresa] = [$this->scent('Canela'), $this->scent('Fresa')];

        $this->stock->move($branch, $mucho, $canela, StockMovementType::Entrada, 30);
        $this->stock->move($branch, $pocoAroma, $canela, StockMovementType::Entrada, 30);
        $this->stock->move($branch, $pocoAroma, $fresa, StockMovementType::Entrada, 2);
        $this->stock->move($branch, $minimoBajo, $canela, StockMovementType::Entrada, 3);
        Stock::where('product_id', $minimoBajo->id)->update(['min_stock' => 2]);

        $this->assertSame([$pocoAroma->id], Product::lowStock()->pluck('id')->all());
        $this->assertSame(1, Product::withAvailableStock()->find($pocoAroma->id)->low_stock_count);

        $this->stock->setCount($branch, $pocoAroma, $fresa, 0);
        $this->assertSame([$pocoAroma->id], Product::outOfStock()->pluck('id')->all());
    }

    public function test_bajo_pedido_no_cuenta_como_bajo(): void
    {
        $branch = $this->branch();
        $personalizada = $this->product('Personalizada');
        $this->stock->move($branch, $personalizada, $this->scent(), StockMovementType::Entrada, 1);
        $personalizada->update(['tracks_stock' => false]);

        $this->assertSame(0, Product::lowStock()->count());
    }

    public function test_lista_de_productos_muestra_stock_y_filtra(): void
    {
        [$centro, $norte, $scent] = [$this->branch('Centro'), $this->branch('Norte'), $this->scent()];
        $poco = $this->product('Poco');
        $mucho = $this->product('Mucho');
        $this->product('Bajo', ['tracks_stock' => false]);
        $this->stock->move($centro, $poco, $scent, StockMovementType::Entrada, 2);
        $this->stock->move($norte, $mucho, $scent, StockMovementType::Entrada, 30);
        $this->actingAs($this->admin());

        Livewire::test(ListProducts::class)
            ->assertSee('Stock disponible')
            ->assertSee('Existencias bajas')
            ->assertSee('Bajo pedido')
            ->filterTable('low_stock')
            ->assertCanSeeTableRecords([$poco])
            ->assertCanNotSeeTableRecords([$mucho]);

        Livewire::test(ListProducts::class)
            ->filterTable('branch', $norte->id)
            ->assertCanSeeTableRecords([$mucho])
            ->assertCanNotSeeTableRecords([$poco]);
    }

    public function test_agregar_y_ajustar_desde_la_sucursal(): void
    {
        [$branch, $product, $scent] = [$this->branch(), $this->product(), $this->scent()];
        $this->actingAs($admin = $this->admin());
        $rm = fn () => Livewire::test(StocksRelationManager::class, ['ownerRecord' => $branch, 'pageClass' => EditBranch::class]);

        $rm()->callTableAction('add_product', data: ['product_id' => $product->id, 'scent_id' => $scent->id, 'quantity' => 6, 'min_stock' => 3])
            ->assertHasNoTableActionErrors();
        $stock = Stock::sole();
        $this->assertSame([6, 3], [$stock->quantity, $stock->min_stock]);

        $rm()->callTableAction('adjust', $stock, ['mode' => 'salida', 'quantity' => 2, 'reason' => 'Se rompió'])
            ->assertHasNoTableActionErrors();
        $this->assertSame(4, $stock->refresh()->quantity);
        $this->assertTrue(StockMovement::where('reason', 'Se rompió')->where('user_id', $admin->id)->exists());

        // Más de lo que hay: no cambia
        $rm()->callTableAction('adjust', $stock, ['mode' => 'salida', 'quantity' => 10, 'reason' => 'x']);
        $this->assertSame(4, $stock->refresh()->quantity);

        // Repetir la combinación no duplica
        $rm()->callTableAction('add_product', data: ['product_id' => $product->id, 'scent_id' => $scent->id, 'quantity' => 1]);
        $this->assertSame(1, Stock::count());
    }

    public function test_existencias_por_color(): void
    {
        [$branch, $scent] = [$this->branch(), $this->scent()];
        $product = $this->product('Cascanueces', ['option_label' => 'Color', 'option_values' => ['Rojo', 'Verde']]);
        $this->actingAs($this->admin());
        $rm = fn () => Livewire::test(StocksRelationManager::class, ['ownerRecord' => $branch, 'pageClass' => EditBranch::class]);

        // Con opción, el color es obligatorio y debe ser uno del producto
        $rm()->callTableAction('add_product', data: ['product_id' => $product->id, 'scent_id' => $scent->id, 'quantity' => 2])
            ->assertHasTableActionErrors(['option' => 'required']);
        $rm()->callTableAction('add_product', data: ['product_id' => $product->id, 'scent_id' => $scent->id, 'option' => 'Azul', 'quantity' => 2])
            ->assertHasTableActionErrors(['option']);

        $rm()->callTableAction('add_product', data: ['product_id' => $product->id, 'scent_id' => $scent->id, 'option' => 'Rojo', 'quantity' => 2])
            ->assertHasNoTableActionErrors();
        $rm()->callTableAction('add_product', data: ['product_id' => $product->id, 'scent_id' => $scent->id, 'option' => 'Verde', 'quantity' => 5])
            ->assertHasNoTableActionErrors();

        $this->assertSame(['Rojo' => 2, 'Verde' => 5], Stock::orderBy('option')->pluck('quantity', 'option')->all());
        $this->assertSame(['Rojo', 'Verde'], StockMovement::orderBy('option')->pluck('option')->all());

        $verde = Stock::where('option', 'Verde')->sole();
        $rm()->callTableAction('adjust', $verde, ['mode' => 'conteo', 'quantity' => 1])->assertHasNoTableActionErrors();
        $this->assertSame([2, 1], [Stock::where('option', 'Rojo')->value('quantity'), $verde->refresh()->quantity]);
        $this->assertSame('Cascanueces (Canela, Verde) en Centro', $verde->label());
    }

    public function test_no_borra_sucursal_con_existencias(): void
    {
        $branch = $this->branch();
        $this->stock->move($branch, $this->product(), $this->scent(), StockMovementType::Entrada, 1);
        $this->actingAs($this->admin());

        Livewire::test(ListBranches::class)->callTableAction('delete', $branch);

        $this->assertNotSoftDeleted($branch);
    }

    public function test_alta_de_sucursal_con_horario_y_validaciones(): void
    {
        $this->actingAs($this->admin());
        $data = [
            'name' => 'Norte', 'host_business' => 'Café X', 'street' => 'Juárez', 'neighborhood' => 'Centro',
            'city' => 'Torreón', 'state' => 'Coahuila', 'postal_code' => '2700', 'google_maps_url' => 'https://evil.example/maps',
            'opening_hours' => [['days' => ['lunes', 'martes'], 'opens' => '10:00', 'closes' => '18:00']],
        ];

        Livewire::test(CreateBranch::class)->fillForm($data)->call('create')
            ->assertHasFormErrors(['postal_code' => 'regex', 'google_maps_url' => 'regex']);

        Livewire::test(CreateBranch::class)
            ->fillForm(['postal_code' => '27000', 'google_maps_url' => 'https://maps.app.goo.gl/abc'] + $data)
            ->call('create')
            ->assertHasNoFormErrors();

        $week = Branch::firstWhere('name', 'Norte')->weeklyHours();
        $this->assertSame('10:00 a 18:00', $week['lunes']);
        $this->assertSame('Cerrado', $week['domingo']);
    }

    public function test_seeder_carga_tres_locales_sin_duplicar(): void
    {
        $this->seed(BranchSeeder::class);
        $this->seed(BranchSeeder::class);

        $this->assertSame(3, Branch::count());
        $this->assertNull(Branch::main());
        $hospital = Branch::firstWhere('name', 'Hospital Ángeles');
        $this->assertSame('Brunetta', $hospital->host_business);
        $this->assertSame('14:00 a 19:00', $hospital->weeklyHours()['lunes']);
        $this->assertSame('Cerrado', Branch::firstWhere('name', 'Gómez Palacio')->weeklyHours()['lunes']);
    }

    public function test_sucursales_solo_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Contador]))
            ->get('/panel_hikari/branches')
            ->assertForbidden();
    }
}
