<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicController extends Controller
{
    /* PÁGINA DE INICIO */

    public function home()
    {
        $featuredProducts = Product::where('is_seasonal', true)
            ->where('is_active', true)
            ->whereHas('category', function ($query) {
                $query->where('is_active', true);
            })
            ->inRandomOrder()
            ->take(25) // 5 grupos de 5 en el carrusel
            ->get(['id', 'name', 'slug', 'price', 'image']);

        $categories = Category::where('is_active', true)
            ->with([
                'products' => function ($query) {
                    $query->where('is_active', true)
                        ->whereNotNull('image')
                        ->limit(4)
                        ->select('id', 'category_id', 'image');
                },
            ])
            ->get();

        return Inertia::render('Welcome', [
            'products' => $featuredProducts,
            'categories' => $categories,
        ]);
    }

    /* DETALLE DE PRODUCTO */

    public function productDetail($slug)
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['sizes', 'category', 'colors'])
            ->whereHas('category', function ($query) {
                $query->where('is_active', true);
            })
            ->firstOrFail();

        $relatedProducts = Product::where('id', '!=', $product->id)
            ->where('is_active', true)
            ->whereHas('category', function ($query) {
                $query->where('is_active', true);
            })
            ->inRandomOrder()
            ->take(4)
            ->get();

        // Aromas del producto (o todos) y su opción (color, etiqueta)
        $scents = $product->availableScents()->map(fn (string $name) => ['id' => $name, 'name' => $name])->values();

        $sizes = Size::orderBy('name')
            ->get(['id', 'name', 'extra_price']);

        return Inertia::render('ProductDetail', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'scents' => $scents,
            'sizes' => $sizes,
            'option' => $product->hasOption() ? ['label' => $product->optionName(), 'values' => $product->optionValues()] : null,
            'branches' => $this->pickupBranches(),
            // null = bajo pedido: no se muestra disponibilidad por local
            'inStock' => $product->tracks_stock ? $product->inStockCombos() : null,
        ]);
    }

    // Locales activos para recoger (datos públicos)
    private function pickupBranches()
    {
        return Branch::where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Branch $branch) => [
                'id' => $branch->id,
                'name' => $branch->name,
                'host_business' => $branch->host_business,
                'address' => $branch->fullAddress(),
            ]);
    }

    /* CATEGORÍAS */

    public function categorias()
    {
        $categories = Category::with('products')
            ->where('is_active', true)
            ->get();

        return Inertia::render('Categorias', [
            'categories' => $categories,
        ]);
    }

    /* CATÁLOGO */

    public function velas(Request $request)
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with('category');

        if ($request->filled('search')) {

            $search = $request->input('search');

            $query->where(function ($q) use ($search) {

                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");

            });

        }

        if ($request->filled('category')) {

            $slug = $request->input('category');

            $query->whereHas('category', function ($q) use ($slug) {
                $q->where('slug', $slug);
            });

        }

        // Solo lo que hay en ese local; un id inválido no filtra
        $branches = $this->pickupBranches();
        $local = $request->integer('local');
        if (! $branches->contains('id', $local)) {
            $local = null;
        }

        if ($local) {
            $query->inStockAt($local);
        }

        $products = $query->orderBy('sort', 'asc')->get();

        $categories = Category::where('is_active', true)
            ->orderBy('sort')
            ->get();

        return Inertia::render('Velas', [
            'products' => $products,
            'categories' => $categories,
            'branches' => $branches,
            'filters' => $request->only(['search', 'category']) + ['local' => $local],
        ]);
    }

    /* CARRITO */

    public function cart()
    {
        return Inertia::render('Cart');
    }

    public function conocenos()
    {
        // Solo datos públicos de los locales activos
        $branches = Branch::where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Branch $branch) => [
                'id' => $branch->id,
                'name' => $branch->name,
                'host_business' => $branch->host_business,
                'address' => $branch->fullAddress(),
                'references' => $branch->references,
                'maps_url' => $branch->google_maps_url,
                'phone' => $branch->phone,
                'hours' => $branch->hoursSummary(),
            ]);

        return Inertia::render('Conocenos', ['branches' => $branches]);
    }

    public function terms()
    {
        return Inertia::render('TerminosCondiciones', $this->legalProps());
    }

    public function returns()
    {
        return Inertia::render('PoliticaDevoluciones', $this->legalProps());
    }

    public function shipping()
    {
        return Inertia::render('PoliticaEnvios', $this->legalProps());
    }

    // Datos comunes de las páginas legales (solo públicos)
    private function legalProps(): array
    {
        $privacy = config('hikari.privacy');

        return [
            'version' => config('hikari.terms_version'),
            'contact' => [
                'responsible' => $privacy['responsible'],
                'address' => $privacy['address'],
                'email' => $privacy['email'],
                'phone' => $privacy['phone'],
                'billing' => config('hikari.billing_email'),
            ],
            'productionDays' => config('hikari.production_days'),
            'shippingNationalCents' => (int) config('hikari.shipping_national_cents'),
            'shippingLocalCents' => (int) config('hikari.shipping_local_cents'),
            'freeShippingFromCents' => (int) config('hikari.free_shipping_from_cents'),
        ];
    }

    public function privacy()
    {
        return Inertia::render('AvisoPrivacidad', [
            'privacy' => config('hikari.privacy'),
        ]);
    }
}
