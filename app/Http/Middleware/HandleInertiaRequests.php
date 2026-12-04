<?php

namespace App\Http\Middleware;

use App\Models\Product;
use App\Support\MexicanPhone;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'flash' => [
                'message' => fn () => $request->session()->get('message'),
            ],
            // Para el aviso simplificado en formularios (solo datos públicos)
            'privacy' => fn () => [
                'responsible' => config('hikari.privacy.responsible'),
                'email' => config('hikari.privacy.email'),
            ],
            // Número de ventas para el botón de WhatsApp (null si falta en .env)
            'whatsapp' => function () {
                $phone = MexicanPhone::parse(config('hikari.whatsapp.sales'));

                return $phone ? ['display' => $phone->display(), 'url' => $phone->whatsappUrl()] : null;
            },
            'all_products' => Product::where('is_active', true)->select('id', 'name', 'slug', 'image')->get(),
        ];
    }
}
