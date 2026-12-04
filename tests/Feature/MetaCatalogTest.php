<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetaCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_publica_solo_productos_activos_con_imagen(): void
    {
        $activa = Category::create(['name' => 'Pilares', 'slug' => 'pilares', 'description' => '-', 'is_active' => true]);
        $oculta = Category::create(['name' => 'Ocultas', 'slug' => 'ocultas', 'description' => '-', 'is_active' => false]);

        $base = ['description' => '', 'price' => '290.00', 'image' => 'products/a.jpg', 'is_active' => true];
        Product::create($base + ['category_id' => $activa->id, 'name' => 'Vela <Rosa> & Miel', 'slug' => 'vela-rosa']);
        Product::create(['category_id' => $activa->id, 'name' => 'Inactiva', 'slug' => 'inactiva', 'is_active' => false] + $base);
        Product::create(['category_id' => $activa->id, 'name' => 'Sin foto', 'slug' => 'sin-foto', 'image' => null] + $base);
        Product::create($base + ['category_id' => $oculta->id, 'name' => 'De categoría oculta', 'slug' => 'oculta']);

        $response = $this->get('/facebook-catalogo.xml')->assertOk();

        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml, 'El feed debe ser XML válido');

        $items = $xml->channel->item;
        $this->assertCount(1, $items);

        $g = $items[0]->children('http://base.google.com/ns/1.0');
        $this->assertSame('Vela <Rosa> & Miel', (string) $g->title);
        $this->assertSame('290.00 MXN', (string) $g->price);
        $this->assertSame('Vela artesanal Hikari de excelente calidad.', (string) $g->description);
        $this->assertStringEndsWith('/storage/products/a.jpg', (string) $g->image_link);
        $this->assertStringEndsWith('/producto/vela-rosa', (string) $g->link);
        $this->assertSame('Pilares', (string) $g->product_type);
    }
}
