<?php

namespace Tests\Feature\Panel;

use App\Enums\UserRole;
use App\Filament\Admin\Pages\CodigoQr;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CodigoQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_genera_qr_a_la_tienda_y_a_una_categoria(): void
    {
        config(['app.admin_emails' => ['admin@hikari.test']]);
        $this->actingAs(User::factory()->create(['email' => 'admin@hikari.test']));
        $category = Category::create(['name' => 'Nutcracker Collection', 'slug' => 'Nutcracker Collection', 'description' => '-', 'is_active' => true]);

        $page = Livewire::test(CodigoQr::class)
            ->assertSee('data:image/svg+xml;base64,', false)
            ->assertSee(url('/'));

        $svg = base64_decode(substr($page->instance()->qr, strlen('data:image/svg+xml;base64,')));
        $this->assertStringContainsString('<svg', $svg);

        $page->set('target', 'categoria-'.$category->id)
            ->assertSee(route('velas', ['category' => 'Nutcracker Collection']));

        // Clave desconocida: vuelve a la tienda
        $page->set('target', 'otro')->assertSet('url', url('/'));
    }

    public function test_contador_no_entra(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Contador]));

        $this->get(CodigoQr::getUrl())->assertForbidden();
    }
}
