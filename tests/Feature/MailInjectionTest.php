<?php

namespace Tests\Feature;

use App\Mail\OrderNeedsShippingQuote;
use App\Models\Order;
use App\Support\Markdown;
use Tests\TestCase;

class MailInjectionTest extends TestCase
{
    public function test_datos_del_cliente_no_crean_enlaces_en_el_correo(): void
    {
        $order = new Order([
            'folio' => 'HK-TEST',
            'shipping_name' => '[Verifica tu cuenta](https://evil.example) **URGENTE**',
            'shipping_phone' => '8711111111',
            'shipping_city' => "Monterrey | <b>x</b>\n| Nueva fila",
            'subtotal_cents' => 1000,
        ]);

        $html = (new OrderNeedsShippingQuote($order, 'https://hikari.test/panel'))->render();

        $this->assertStringNotContainsString('href="https://evil.example"', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
        $this->assertStringNotContainsString('>URGENTE</strong>', $html);
        $this->assertStringContainsString('Verifica tu cuenta', $html);
    }

    public function test_escape_de_markdown(): void
    {
        $this->assertSame('\[a\]\(b\) \*\*c\*\* \| d', Markdown::escape("[a](b) **c**\n| d"));
        $this->assertSame('', Markdown::escape(null));
    }
}
