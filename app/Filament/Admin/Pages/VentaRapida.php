<?php

namespace App\Filament\Admin\Pages;

use App\Enums\OrderOrigin;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesEvent;
use App\Models\Scent;
use App\Models\Size;
use App\Services\QuickSaleService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

// Caja para bazares: lista de velas, ticket y cobro (iPad)
class VentaRapida extends Page
{
    protected string $view = 'filament.admin.pages.venta-rapida';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'Venta rápida';

    protected static ?string $title = 'Venta rápida';

    protected static ?string $slug = 'venta-rapida';

    protected static ?int $navigationSort = -1;

    public string $eventName = '';

    public string $search = '';

    public ?int $categoryId = null;

    // Vela elegida, esperando aroma y tamaño
    public ?int $pickingId = null;

    public ?string $pickScent = null;

    public ?string $pickSize = null;

    public ?string $pickOption = null;

    /** @var array<string, array{product_id:int, name:string, scent:string, size:?string, option:?string, quantity:int, unit_cents:int}> */
    public array $cart = [];

    public string $method = 'efectivo';

    public string $reference = '';

    public ?int $lastOrderId = null;

    // Evento cuyo resumen se ve (abierto o cerrado)
    #[Url(as: 'resumen')]
    public ?int $summaryId = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    #[Computed]
    public function event(): ?SalesEvent
    {
        return SalesEvent::open()->latest('opened_at')->first();
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::where('is_active', true)->orderBy('sort')->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function products(): Collection
    {
        return Product::query()
            ->with('category:id,slug')
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->when(trim($this->search) !== '', fn ($q) => $q->where('name', 'like', '%'.trim($this->search).'%'))
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['id', 'category_id', 'name', 'price', 'image', 'size']);
    }

    #[Computed]
    public function picking(): ?Product
    {
        return $this->pickingId ? Product::with(['category:id,slug', 'scents'])->find($this->pickingId) : null;
    }

    #[Computed]
    public function scents(): Collection
    {
        // Los del producto elegido (si tiene) o todos
        return $this->picking?->availableScents() ?? Scent::where('is_active', true)->orderBy('name')->pluck('name');
    }

    #[Computed]
    public function sizes(): Collection
    {
        return Size::orderBy('extra_price')->get(['name', 'extra_price']);
    }

    #[Computed]
    public function totalCents(): int
    {
        return (int) collect($this->cart)->sum(fn ($line) => $line['unit_cents'] * $line['quantity']);
    }

    #[Computed]
    public function recentSales(): Collection
    {
        if (! $this->event) {
            return collect();
        }

        return $this->event->orders()->with('payments')->latest('id')->limit(6)->get();
    }

    #[Computed]
    public function summary(): ?array
    {
        $event = $this->summaryId ? SalesEvent::find($this->summaryId) : null;

        return $event ? ['event' => $event, ...app(QuickSaleService::class)->summary($event)] : null;
    }

    #[Computed]
    public function pastEvents(): Collection
    {
        return SalesEvent::whereNotNull('closed_at')->latest('opened_at')->limit(5)->get();
    }

    public function paymentMethods(): array
    {
        return [
            PaymentMethod::Efectivo->value => 'Efectivo',
            PaymentMethod::Tarjeta->value => 'Terminal',
            PaymentMethod::Transferencia->value => 'Transferencia',
        ];
    }

    public function openEvent(): void
    {
        $this->validate(['eventName' => ['required', 'string', 'max:120']], attributes: ['eventName' => 'nombre del evento']);

        $this->guard(fn () => app(QuickSaleService::class)->open(trim($this->eventName), auth()->user()));
        $this->eventName = '';
        unset($this->event);
    }

    public function closeEvent(): void
    {
        $event = $this->event;

        if (! $event) {
            return;
        }

        app(QuickSaleService::class)->close($event);
        $this->reset('cart', 'pickingId', 'lastOrderId');
        $this->summaryId = $event->id;
        unset($this->event, $this->summary);
    }

    public function showSummary(?int $eventId): void
    {
        $this->summaryId = $eventId;
        unset($this->summary);
    }

    public function pick(int $productId): void
    {
        $this->pickingId = $productId;
        $this->pickSize = $this->picking?->hasSizeOptions() ? $this->sizes->first()?->name : null;
        $this->pickOption = null;

        // Conserva el último aroma si sigue activo
        if (! $this->scents->contains($this->pickScent)) {
            $this->pickScent = null;
        }
    }

    public function cancelPick(): void
    {
        $this->pickingId = null;
    }

    public function addToCart(): void
    {
        $product = $this->picking;

        if (! $product) {
            return;
        }

        if (! $this->scents->contains($this->pickScent)) {
            $this->addError('pickScent', 'Elige el aroma.');

            return;
        }

        $option = $product->hasOption() ? $this->pickOption : null;

        if ($product->hasOption() && ! in_array($option, $product->optionValues(), true)) {
            $this->addError('pickOption', 'Elige '.mb_strtolower($product->optionName()).'.');

            return;
        }

        $size = $product->hasSizeOptions() ? $this->pickSize : $product->size;
        $key = implode('|', [$product->id, $this->pickScent, $size, $option]);

        if (isset($this->cart[$key])) {
            $this->cart[$key]['quantity']++;
        } else {
            $this->cart[$key] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'scent' => $this->pickScent,
                'size' => $size,
                'option' => $option,
                'quantity' => 1,
                'unit_cents' => $product->unitPriceCents($size),
            ];
        }

        // Sigue abierto para agregar otros aromas rápido
        $this->resetErrorBag();
    }

    public function changeQuantity(string $key, int $delta): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }

        $quantity = $this->cart[$key]['quantity'] + $delta;

        if ($quantity < 1) {
            unset($this->cart[$key]);
        } else {
            $this->cart[$key]['quantity'] = min($quantity, 999);
        }
    }

    public function clearCart(): void
    {
        $this->reset('cart', 'reference');
    }

    public function charge(): void
    {
        $event = $this->event;
        $method = PaymentMethod::tryFrom($this->method);

        if (! $event || ! $method) {
            return;
        }

        $items = collect($this->cart)->map(fn ($line) => [
            'product_id' => $line['product_id'],
            'scent' => $line['scent'],
            'size' => $line['size'],
            'option' => $line['option'] ?? null,
            'quantity' => $line['quantity'],
        ])->values()->all();

        $order = $this->guard(fn () => app(QuickSaleService::class)->sell($event, $items, $method, trim($this->reference) ?: null));

        if (! $order) {
            return;
        }

        $this->lastOrderId = $order->id;
        $this->reset('cart', 'reference');
        unset($this->recentSales);

        Notification::make()
            ->title("Venta {$order->folio} registrada")
            ->body('$'.number_format($order->total_cents / 100, 2).' · '.$this->paymentMethods()[$method->value])
            ->success()
            ->send();
    }

    public function voidSale(int $orderId): void
    {
        $order = Order::where('origin', OrderOrigin::Bazar)->find($orderId);

        if (! $order) {
            return;
        }

        $this->guard(fn () => app(QuickSaleService::class)->void($order));
        unset($this->recentSales);

        Notification::make()->title("Venta {$order->folio} anulada")->warning()->send();
    }

    public function isVoided(Order $order): bool
    {
        return $order->status === OrderStatus::Cancelado;
    }

    // Muestra los errores del servicio como aviso en pantalla
    private function guard(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (ValidationException $e) {
            Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();

            return null;
        }
    }
}
