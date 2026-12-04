<?php

namespace Tests\Feature\Products;

use App\Filament\Admin\Resources\Products\Pages\CreateProduct;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProductImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['app.admin_emails' => ['admin@hikari.test']]);
        $this->actingAs(User::factory()->create(['email' => 'admin@hikari.test']));
    }

    private function data(UploadedFile $image): array
    {
        $category = Category::create(['name' => 'Pilares', 'slug' => 'pilares', 'description' => '-', 'is_active' => true]);

        return ['category_id' => $category->id, 'name' => 'Vela', 'slug' => 'vela', 'description' => '-', 'price' => 100, 'image' => $image];
    }

    public function test_rechaza_svg(): void
    {
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        Livewire::test(CreateProduct::class)
            ->fillForm($this->data($svg))
            ->call('create')
            ->assertHasFormErrors(['image']);
    }

    public function test_acepta_webp(): void
    {
        Livewire::test(CreateProduct::class)
            ->fillForm($this->data(UploadedFile::fake()->createWithContent('vela.webp', file_get_contents(base_path('database/seeders/images/nutcracker/el-cascanueces.webp')))))
            ->call('create')
            ->assertHasNoFormErrors(['image']);
    }
}
