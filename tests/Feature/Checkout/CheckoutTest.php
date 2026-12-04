<?php

namespace Tests\Feature\Checkout;

use App\Enums\DeliveryMethod;
use App\Enums\OrderOrigin;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\OrderNeedsShippingQuote;
use App\Models\Order;
use App\Services\Payments\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use CatalogFixtures, RefreshDatabase;

    private FakePaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();
        config(['services.stripe.secret' => 'sk_test_fake', 'services.stripe.webhook_secret' => 'whsec_test', 'hikari.shipping_national_cents' => 15000]);
        $this->gateway = new FakePaymentGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);
    }

    public function test_pagina_de_checkout_carga(): void
    {
        // El C.P. del local sirve para sugerir el más cercano
        $this->get('/checkout')->assertOk()->assertInertia(fn ($page) => $page->where('branches.0.postal_code', '27000'));
    }

    public function test_crea_pedido_con_precios_del_servidor_y_redirige_a_stripe(): void
    {
        // Precio manipulado en el navegador: se ignora
        $data = $this->checkoutData();
        $data['items'][0]['price'] = 1;

        $this->post('/checkout', $data, ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', 'https://checkout.stripe.test/cs_test_1');

        $order = Order::with('items', 'payments', 'customer')->sole();

        $this->assertSame('HK-001', $order->folio);
        $this->assertSame(OrderOrigin::Web, $order->origin);
        $this->assertSame(OrderStatus::Pendiente, $order->status);
        // 2 × 290 + 1 × (390 + 260)
        $this->assertSame(123000, $order->total_cents);
        $this->assertSame(65000, $order->items[1]->unit_price_cents);
        $this->assertSame('Grande', $order->items[1]->size);
        $this->assertSame('250g', $order->items[0]->size);
        $this->assertSame('ana@example.com', $order->customer->email);
        $this->assertNotNull($order->privacy_accepted_at);
        $this->assertSame(config('hikari.privacy.version'), $order->privacy_version);

        $payment = $order->payments->sole();
        $this->assertSame('stripe', $payment->provider);
        $this->assertSame(PaymentStatus::Pendiente, $payment->status);
        $this->assertSame('cs_test_1', $payment->reference);
        // El firewall de Neubox bloquea el parámetro session_id
        $this->assertStringEndsWith('?pago={CHECKOUT_SESSION_ID}', $this->gateway->sessions['cs_test_1']['successUrl']);
    }

    public function test_exige_aceptar_aviso_de_privacidad(): void
    {
        $this->post('/checkout', $this->checkoutData(['privacy_accepted' => false]))
            ->assertSessionHasErrors('privacy_accepted');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_pagina_de_aviso_de_privacidad(): void
    {
        $this->get('/aviso-de-privacidad')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('AvisoPrivacidad')->has('privacy.version'));
    }

    public function test_envio_nacional_suma_costo_y_pide_direccion(): void
    {
        $this->post('/checkout', $this->checkoutData(['delivery' => 'nacional']))
            ->assertSessionHasErrors(['shipping_address', 'shipping_city', 'shipping_state', 'shipping_postal_code']);

        $this->post('/checkout', $this->checkoutData([
            'delivery' => 'nacional',
            'shipping_address' => 'Av. Juárez 100, Centro',
            'shipping_city' => 'Torreón',
            'shipping_state' => 'Coahuila',
            'shipping_postal_code' => '27000',
        ]));

        $order = Order::sole();
        $this->assertSame(15000, $order->shipping_cents);
        $this->assertSame(138000, $order->total_cents);
    }

    public function test_envio_nacional_sin_tarifa_queda_pendiente_y_avisa(): void
    {
        Mail::fake();
        // Sin Stripe también se registra: no se cobra en línea
        config(['hikari.shipping_national_cents' => 0, 'services.stripe.secret' => null, 'hikari.privacy.email' => 'hikari@example.com']);

        $response = $this->post('/checkout', $this->checkoutData([
            'delivery' => 'nacional',
            'pickup_branch_id' => null,
            'shipping_address' => 'Av. Juárez 100, Centro',
            'shipping_city' => 'Monterrey',
            'shipping_state' => 'Nuevo León',
            'shipping_postal_code' => '64000',
        ]))->assertSessionHasNoErrors();

        $order = Order::sole();
        $this->assertSame(DeliveryMethod::Nacional, $order->delivery_method);
        $this->assertSame(OrderStatus::Pendiente, $order->status);
        $this->assertSame(0, $order->shipping_cents);
        $this->assertSame(0, $order->payments()->count());

        Mail::assertQueued(OrderNeedsShippingQuote::class, fn ($mail) => $mail->hasTo('hikari@example.com') && $mail->order->is($order));

        // Página de recibido solo con el enlace firmado
        $this->get($response->headers->get('Location'))
            ->assertInertia(fn ($page) => $page->component('CheckoutSuccess')->where('order.folio', $order->folio)->where('shippingQuote', true));
        $this->get('/pedido/recibido/'.$order->folio)->assertForbidden();
    }

    public function test_domicilio_fuera_de_la_laguna_se_vuelve_nacional(): void
    {
        Mail::fake();
        config(['hikari.shipping_local_cents' => 5000, 'hikari.shipping_national_cents' => 0, 'hikari.privacy.email' => 'hikari@example.com']);
        $data = ['delivery' => 'domicilio', 'pickup_branch_id' => null, 'shipping_address' => 'Calle 1, Centro', 'shipping_city' => 'Saltillo'];

        $this->post('/checkout', $this->checkoutData($data + ['shipping_postal_code' => '25000']))->assertSessionHasNoErrors();

        $order = Order::sole();
        $this->assertSame(DeliveryMethod::Nacional, $order->delivery_method);
        $this->assertSame(0, $order->shipping_cents);
        Mail::assertQueued(OrderNeedsShippingQuote::class);

        // Gómez Palacio y Lerdo sí son locales
        $this->assertTrue(DeliveryMethod::isLocalPostalCode('35000'));
        $this->assertTrue(DeliveryMethod::isLocalPostalCode('35150'));
        $this->assertFalse(DeliveryMethod::isLocalPostalCode('64000'));
    }

    public function test_recoger_en_local_guarda_el_local_sin_costo(): void
    {
        $this->post('/checkout', $this->checkoutData(['pickup_branch_id' => null]))
            ->assertSessionHasErrors('pickup_branch_id');

        $this->branch->update(['is_active' => false]);
        $this->post('/checkout', $this->checkoutData())->assertSessionHasErrors('pickup_branch_id');
        $this->branch->update(['is_active' => true]);

        $this->post('/checkout', $this->checkoutData(['shipping_address' => 'Ignorada', 'shipping_city' => 'X']));

        $order = Order::sole();
        $this->assertSame(DeliveryMethod::Recoger, $order->delivery_method);
        $this->assertSame($this->branch->id, $order->pickupBranch->id);
        $this->assertSame(0, $order->shipping_cents);
        $this->assertNull($order->shipping_address);
    }

    public function test_domicilio_local_cobra_tarifa_y_pide_direccion(): void
    {
        config(['hikari.shipping_local_cents' => 8000]);
        $data = ['delivery' => 'domicilio', 'pickup_branch_id' => null];

        $this->post('/checkout', $this->checkoutData($data))
            ->assertSessionHasErrors(['shipping_address', 'shipping_city', 'shipping_postal_code'])
            ->assertSessionDoesntHaveErrors(['shipping_state']);

        $this->post('/checkout', $this->checkoutData($data + ['shipping_address' => 'Calle 1, Centro', 'shipping_city' => 'Torreón', 'shipping_postal_code' => '27000']));

        $order = Order::sole();
        $this->assertSame(DeliveryMethod::Domicilio, $order->delivery_method);
        $this->assertNull($order->pickup_branch_id);
        $this->assertSame(8000, $order->shipping_cents);
        $this->assertSame(131000, $order->total_cents);
    }

    public function test_domicilio_sin_tarifa_solo_desde_envio_gratis(): void
    {
        config(['hikari.shipping_local_cents' => 0]);
        $data = ['delivery' => 'domicilio', 'shipping_address' => 'Calle 1, Centro', 'shipping_city' => 'Torreón', 'shipping_postal_code' => '27000'];

        // $1,230: se cotiza por WhatsApp
        $this->post('/checkout', $this->checkoutData($data))->assertSessionHasErrors('delivery');
        $this->assertSame(0, Order::count());

        // $2,030 + $650 = $2,680: gratis
        $big = $this->checkoutData($data);
        $big['items'][0]['quantity'] = 7;
        $this->post('/checkout', $big);

        $this->assertSame(0, Order::sole()->shipping_cents);
    }

    public function test_envio_nacional_gratis_desde_2500(): void
    {
        $data = $this->checkoutData([
            'delivery' => 'nacional',
            'shipping_address' => 'Av. Juárez 100, Centro',
            'shipping_city' => 'Monterrey',
            'shipping_state' => 'Nuevo León',
            'shipping_postal_code' => '64000',
        ]);
        $data['items'][1]['quantity'] = 3; // 580 + 1,950 = 2,530

        $this->post('/checkout', $data)->assertSessionHasNoErrors();

        $order = Order::sole();
        $this->assertSame(0, $order->shipping_cents);
        $this->assertSame(253000, $order->total_cents);
    }

    public function test_rechaza_aroma_inactivo_y_tamano_invalido(): void
    {
        $data = $this->checkoutData();
        $data['items'][0]['scent'] = 'Lavanda';
        $data['items'][1]['size'] = 'Gigante';

        $this->post('/checkout', $data)->assertSessionHasErrors('items.0.scent');
        $this->assertSame(0, Order::count());
    }

    public function test_rechaza_producto_inactivo(): void
    {
        $this->vela->update(['is_active' => false]);

        $this->post('/checkout', $this->checkoutData())->assertSessionHasErrors('items.0.product_id');
        $this->assertSame(0, Order::count());
    }

    public function test_sin_llaves_de_stripe_no_crea_pedido(): void
    {
        config(['services.stripe.secret' => null]);

        $this->post('/checkout', $this->checkoutData())->assertSessionHasErrors('payment');
        $this->assertSame(0, Order::count());
    }

    public function test_si_stripe_falla_el_pedido_queda_cancelado(): void
    {
        $this->gateway->fail = true;

        $this->post('/checkout', $this->checkoutData())->assertSessionHasErrors('payment');

        $this->assertSame(OrderStatus::Cancelado, Order::sole()->status);
    }

    public function test_cliente_existente_se_reutiliza_por_correo(): void
    {
        $this->post('/checkout', $this->checkoutData());
        // Otro pedido con el mismo correo no cambia la ficha del cliente
        $this->post('/checkout', $this->checkoutData(['email' => 'ANA@example.com', 'name' => 'Otra', 'phone' => '8719999999']));

        $this->assertSame(2, Order::count());
        $this->assertSame(1, Order::query()->distinct()->count('customer_id'));
        $last = Order::latest('id')->first();
        $this->assertSame('Ana López', $last->customer->name);
        $this->assertSame('8711234567', $last->customer->phone);
        $this->assertSame('8719999999', $last->shipping_phone);
    }

    public function test_sin_secreto_del_webhook_no_hay_pagos_en_linea(): void
    {
        config(['services.stripe.webhook_secret' => null]);

        $this->post('/checkout', $this->checkoutData())->assertSessionHasErrors('payment');
        $this->assertSame(0, Order::count());
    }

    public function test_pagina_de_confirmacion(): void
    {
        $this->post('/checkout', $this->checkoutData());

        $this->get('/pedido/confirmado?pago=cs_test_1')
            ->assertOk()
            ->assertSee('HK-001');
        // Enlaces viejos con session_id siguen sirviendo
        $this->get('/pedido/confirmado?session_id=cs_test_1')->assertOk();

        $this->get('/pedido/confirmado?pago=cs_otra')->assertNotFound();
        $this->get('/pedido/confirmado?pago[]=1')->assertNotFound();
        $this->get('/pedido/confirmado')->assertNotFound();
    }

    public function test_limite_de_intentos(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/checkout', ['items' => []]);
        }

        $this->post('/checkout', ['items' => []])->assertStatus(429);
    }

    public function test_limite_diario_por_ip(): void
    {
        $this->travelTo(now()->startOfDay());

        for ($i = 0; $i < 50; $i++) {
            $this->post('/checkout', ['items' => []]);
            $this->travel(2)->minutes();
        }

        $this->post('/checkout', ['items' => []])->assertStatus(429);
    }
}
