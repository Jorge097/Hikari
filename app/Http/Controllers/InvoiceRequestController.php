<?php

namespace App\Http\Controllers;

use App\Filament\Admin\Resources\Invoices\InvoiceResource;
use App\Http\Requests\InvoiceRequestForm;
use App\Mail\InvoiceRequested;
use App\Models\Order;
use App\Services\Invoicing\InvoiceService;
use App\Support\SatCatalogs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

// Solicitud de factura por el cliente con folio + correo
class InvoiceRequestController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('SolicitarFactura', [
            'folio' => $request->query('folio'),
            'taxRegimes' => SatCatalogs::TAX_REGIMES,
            'cfdiUses' => SatCatalogs::CFDI_USES,
        ]);
    }

    public function store(InvoiceRequestForm $request, InvoiceService $invoices): RedirectResponse
    {
        $data = $request->validated();

        // Mismo mensaje si no existe o el correo no coincide
        $order = Order::with('customer')->where('folio', $data['folio'])->first();

        if (! $order || strtolower((string) $order->customer?->email) !== strtolower($data['email'])) {
            return back()->withErrors(['folio' => 'No encontramos un pedido con ese folio y correo.']);
        }

        $invoice = $invoices->request($order, $data);

        // Aviso al correo de contacto para emitirla a mano
        if ($to = config('hikari.privacy.email')) {
            Mail::to($to)->queue(new InvoiceRequested($invoice, InvoiceResource::getUrl('view', ['record' => $invoice], panel: 'admin')));
        }

        return redirect()->route('invoice.request')
            ->with('message', "Recibimos tu solicitud de factura del pedido {$order->folio}. Te la enviaremos por correo.");
    }
}
