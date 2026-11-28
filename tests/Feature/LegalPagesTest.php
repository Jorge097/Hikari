<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_terminos_muestran_contacto_y_costo_de_envio(): void
    {
        config([
            'hikari.privacy.responsible' => 'Charlotte Ejemplo',
            'hikari.privacy.email' => 'hola@example.com',
            'hikari.shipping_national_cents' => 15000,
            'hikari.billing_email' => 'facturas@example.com',
        ]);

        $this->get('/terminos-y-condiciones')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('TerminosCondiciones')
            ->where('version', config('hikari.terms_version'))
            ->where('contact.responsible', 'Charlotte Ejemplo')
            ->where('contact.email', 'hola@example.com')
            ->where('contact.billing', 'facturas@example.com')
            ->where('shippingNationalCents', 15000));
    }

    public function test_politicas_de_devoluciones_y_envios(): void
    {
        config(['hikari.privacy.email' => 'hikari@example.com', 'hikari.privacy.address' => 'Torreón, Coahuila, México']);

        $this->get('/politica-de-devoluciones')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('PoliticaDevoluciones')
            ->where('contact.email', 'hikari@example.com'));

        $this->get('/politica-de-envios')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('PoliticaEnvios')
            ->where('productionDays.standard', [1, 3])
            ->where('productionDays.custom', [5, 7])
            ->where('contact.address', 'Torreón, Coahuila, México')
            ->where('freeShippingFromCents', config('hikari.free_shipping_from_cents'))
            ->has('shippingLocalCents'));
    }

    public function test_aviso_de_privacidad_y_datos_compartidos_para_el_aviso_simplificado(): void
    {
        config(['hikari.privacy.responsible' => 'Charlotte Ejemplo', 'hikari.privacy.email' => 'hola@example.com']);

        $this->get('/aviso-de-privacidad')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('AvisoPrivacidad')
            ->where('privacy.version', config('hikari.privacy.version'))
            // Compartido en todas las páginas para el aviso simplificado
            ->where('privacy.responsible', 'Charlotte Ejemplo'));
    }
}
