<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Admin\Resources\Orders\OrderResource;
use App\Http\Requests\CheckoutRequest;
use App\Mail\OrderNeedsShippingQuote;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Stock;
use App\Services\CheckoutService;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CheckoutController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Checkout', [
            // Tarifas (0 = se cotiza por WhatsApp) y envío gratis; el servidor recalcula
            'shippingRates' => [
                'domicilio' => DeliveryMethod::Domicilio->rateCents(),
                'nacional' => DeliveryMethod::Nacional->rateCents(),
            ],
            'freeShippingFromCents' => (int) config('hikari.free_shipping_from_cents'),
            'localPostalCodes' => (string) config('hikari.local_postal_codes'),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get()
                ->map(fn (Branch $branch) => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'host_business' => $branch->host_business,
                    'address' => $branch->fullAddress(),
                    'postal_code' => $branch->postal_code,
                    'hours' => $branch->hoursSummary(),
                ]),
            'onlinePaymentsEnabled' => $this->stripeConfigured(),
            // Para avisar qué velas no están en el local elegido
            'inStock' => Stock::publicAvailability(),
            'stockedProductIds' => Product::where('tracks_stock', true)->pluck('id'),
        ]);
    }

    public function store(CheckoutRequest $request, CheckoutService $checkout): HttpResponse|RedirectResponse
    {
        $data = $request->validated();
        $quoted = $checkout->deliveryMethod($data)->quotedLater();

        if (! $quoted && ! $this->stripeConfigured()) {
            return back()->withErrors(['payment' => 'Los pagos en línea no están disponibles en este momento. Intenta de nuevo más tarde.']);
        }

        $order = $checkout->createOrder($data);

        // Envío nacional: queda pendiente, sin cobro, y se avisa a Hikari
        if ($quoted) {
            if ($to = config('hikari.privacy.email')) {
                Mail::to($to)->queue(new OrderNeedsShippingQuote($order, OrderResource::getUrl('view', ['record' => $order], panel: 'admin')));
            }

            return redirect()->to(URL::temporarySignedRoute('checkout.received', now()->addDay(), ['folio' => $order->folio]));
        }

        try {
            $session = app(PaymentGateway::class)->createCheckoutSession(
                $order,
                // "pago" y no "session_id": el firewall de Neubox bloquea session_id
                route('checkout.success').'?pago={CHECKOUT_SESSION_ID}',
                route('checkout.cancel'),
            );
        } catch (\Throwable $e) {
            Log::error('Stripe: no se pudo crear la sesión', ['folio' => $order->folio, 'error' => $e->getMessage()]);
            $order->update(['status' => OrderStatus::Cancelado, 'notes' => trim($order->notes."\nNo se pudo iniciar el pago en Stripe.")]);

            return back()->withErrors(['payment' => 'No pudimos iniciar el pago. Intenta de nuevo en unos minutos.']);
        }

        // Pago pendiente ligado a la sesión
        $order->payments()->create([
            'provider' => 'stripe',
            'status' => PaymentStatus::Pendiente,
            'amount_cents' => $order->total_cents,
            'currency' => $order->currency,
            'reference' => $session['id'],
        ]);

        // Redirección completa al Checkout de Stripe
        return Inertia::location($session['url']);
    }

    public function success(Request $request): Response
    {
        // session_id[]=… daba error 500
        $sessionId = $request->query('pago', $request->query('session_id'));
        abort_unless(is_string($sessionId) && $sessionId !== '', 404);

        $payment = Payment::with('order')
            ->where('provider', 'stripe')
            ->where('reference', $sessionId)
            ->first();

        abort_unless($payment, 404);

        $order = $payment->order;

        return Inertia::render('CheckoutSuccess', [
            'order' => [
                'folio' => $order->folio,
                'status' => $order->status->value,
                'status_label' => $order->status->getLabel(),
                'total_cents' => $order->total_cents,
                'currency' => $order->currency,
            ],
        ]);
    }

    // Pedido nacional registrado sin pago (enlace firmado)
    public function received(string $folio): Response
    {
        $order = Order::where('folio', $folio)->firstOrFail();

        return Inertia::render('CheckoutSuccess', [
            'order' => [
                'folio' => $order->folio,
                'status' => $order->status->value,
                'status_label' => $order->status->getLabel(),
                'total_cents' => $order->total_cents,
                'currency' => $order->currency,
            ],
            'shippingQuote' => true,
        ]);
    }

    public function cancel(): RedirectResponse
    {
        return redirect()->route('cart')->with('message', 'Cancelaste el pago. Tu carrito sigue aquí.');
    }

    private function stripeConfigured(): bool
    {
        // Sin el secreto del webhook los pagos no se confirmarían de forma segura
        return filled(config('services.stripe.secret')) && filled(config('services.stripe.webhook_secret'));
    }
}
