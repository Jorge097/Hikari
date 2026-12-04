<x-filament-panels::page>
    @php
        $money = fn (int $cents) => '$'.number_format($cents / 100, 2);
        $event = $this->event;
        $summary = $this->summary;
    @endphp

    <style>
        .vr { --vr-line: var(--gray-200); --vr-soft: var(--gray-50); --vr-card: #fff; --vr-ink: var(--gray-950); --vr-mute: var(--gray-500); color: var(--vr-ink); }
        .dark .vr { --vr-line: rgb(255 255 255 / .1); --vr-soft: rgb(255 255 255 / .04); --vr-card: var(--gray-900); --vr-ink: #fff; --vr-mute: var(--gray-400); }
        .vr-grid { display: grid; gap: 1rem; align-items: start; }
        @media (min-width: 760px) { .vr-grid { grid-template-columns: minmax(0, 1fr) 320px; } }
        @media (min-width: 1200px) { .vr-grid { grid-template-columns: minmax(0, 1fr) 380px; } }
        .vr-card { background: var(--vr-card); border: 1px solid var(--vr-line); border-radius: 1rem; }
        .vr-pad { padding: 1rem; }
        .vr-row { display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; }
        .vr-between { display: flex; justify-content: space-between; align-items: center; gap: .75rem; }
        .vr-input { width: 100%; min-height: 3rem; padding: .65rem .9rem; border-radius: .75rem; border: 1px solid var(--vr-line); background: var(--vr-card); color: var(--vr-ink); font-size: 1rem; }
        .vr-chip { min-height: 2.75rem; padding: .5rem 1rem; border-radius: 999px; border: 1px solid var(--vr-line); background: var(--vr-card); font-weight: 600; font-size: .9rem; white-space: nowrap; }
        .vr-chip[aria-pressed="true"] { background: var(--vr-ink); color: var(--vr-card); border-color: var(--vr-ink); }
        .vr-chips { display: flex; gap: .5rem; overflow-x: auto; padding-bottom: .25rem; scrollbar-width: none; }
        .vr-products { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); }
        .vr-product { text-align: left; overflow: hidden; display: flex; flex-direction: column; transition: transform .15s ease; -webkit-tap-highlight-color: transparent; }
        .vr-product:active { transform: scale(.97); }
        .vr-thumb { aspect-ratio: 1 / 1; width: 100%; object-fit: cover; background: var(--vr-soft); display: grid; place-items: center; font-size: 2rem; font-weight: 800; color: var(--vr-mute); }
        .vr-product-body { padding: .6rem .75rem .75rem; display: grid; gap: .15rem; }
        .vr-name { font-weight: 700; font-size: .92rem; line-height: 1.2; text-wrap: balance; }
        .vr-price { font-weight: 800; font-variant-numeric: tabular-nums; }
        .vr-mute { color: var(--vr-mute); font-size: .85rem; }
        .vr-ticket { position: sticky; top: 5rem; display: grid; gap: .75rem; }
        .vr-line { display: grid; grid-template-columns: 1fr auto; gap: .5rem; padding: .6rem 0; border-bottom: 1px solid var(--vr-line); }
        .vr-qty { display: inline-flex; align-items: center; gap: .25rem; }
        .vr-qty button { width: 2.5rem; height: 2.5rem; border-radius: .6rem; border: 1px solid var(--vr-line); font-size: 1.2rem; font-weight: 700; background: var(--vr-card); }
        .vr-total { font-size: 2rem; font-weight: 900; font-variant-numeric: tabular-nums; letter-spacing: -.02em; }
        .vr-methods { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
        .vr-method { min-height: 3.25rem; border-radius: .75rem; border: 1px solid var(--vr-line); font-weight: 700; font-size: .9rem; background: var(--vr-card); }
        .vr-method[aria-pressed="true"] { border-color: var(--primary-500); background: color-mix(in oklab, var(--primary-500) 14%, transparent); }
        .vr-charge { min-height: 4rem; border-radius: 1rem; background: var(--primary-500); color: #1c1917; font-size: 1.25rem; font-weight: 900; width: 100%; transition: transform .15s ease, opacity .15s ease; }
        .vr-charge:active { transform: scale(.98); }
        .vr-charge:disabled { opacity: .4; }
        .vr-ghost { min-height: 2.75rem; padding: .5rem 1rem; border-radius: .75rem; border: 1px solid var(--vr-line); font-weight: 600; background: var(--vr-card); }
        .vr-danger { color: var(--danger-600); }
        .vr-sheet { position: fixed; inset: 0; z-index: 40; display: grid; place-items: end center; background: rgb(0 0 0 / .45); animation: vr-fade .15s ease; }
        @media (min-width: 760px) { .vr-sheet { place-items: center; } }
        .vr-sheet-body { width: min(560px, 100%); max-height: 90dvh; overflow-y: auto; border-radius: 1.25rem 1.25rem 0 0; padding: 1.25rem; animation: vr-rise .2s cubic-bezier(.2, .8, .2, 1); }
        @media (min-width: 760px) { .vr-sheet-body { border-radius: 1.25rem; } }
        .vr-options { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: .5rem; }
        .vr-option { min-height: 3rem; padding: .5rem .75rem; border-radius: .75rem; border: 1px solid var(--vr-line); font-weight: 600; text-align: left; background: var(--vr-card); }
        .vr-option[aria-pressed="true"] { border-color: var(--vr-ink); background: var(--vr-ink); color: var(--vr-card); }
        .vr-stats { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
        .vr-stat strong { display: block; font-size: 1.6rem; font-weight: 900; font-variant-numeric: tabular-nums; }
        .vr-table { width: 100%; border-collapse: collapse; font-size: .95rem; }
        .vr-table th, .vr-table td { padding: .6rem .5rem; border-bottom: 1px solid var(--vr-line); text-align: left; }
        .vr-table td.num, .vr-table th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .vr-voided { opacity: .5; text-decoration: line-through; }
        @keyframes vr-fade { from { opacity: 0; } }
        @keyframes vr-rise { from { opacity: 0; transform: translateY(24px); } }
        @media (prefers-reduced-motion: reduce) {
            .vr-product, .vr-charge { transition: opacity .15s ease; }
            .vr-product:active, .vr-charge:active { transform: none; }
            .vr-sheet-body { animation: vr-fade .15s ease; }
        }
        @media print {
            .fi-sidebar, .fi-topbar, .vr-noprint { display: none !important; }
        }
    </style>

    <div class="vr">
        @if ($summary)
            {{-- Resumen del evento --}}
            <div class="vr-card vr-pad" style="display:grid;gap:1.25rem">
                <div class="vr-between">
                    <div>
                        <p class="vr-mute">{{ $summary['event']->isOpen() ? 'Resumen hasta ahora' : 'Evento cerrado' }}</p>
                        <h2 style="font-size:1.5rem;font-weight:900;letter-spacing:-.02em">{{ $summary['event']->name }}</h2>
                        <p class="vr-mute">
                            {{ $summary['event']->opened_at->format('d/m/Y H:i') }}
                            @if ($summary['event']->closed_at) – {{ $summary['event']->closed_at->format('d/m/Y H:i') }} @endif
                        </p>
                    </div>
                    <div class="vr-row vr-noprint">
                        <button type="button" class="vr-ghost" onclick="window.print()">Imprimir</button>
                        <button type="button" class="vr-ghost" wire:click="showSummary(null)">{{ $event ? 'Volver a la caja' : 'Listo' }}</button>
                    </div>
                </div>

                <div class="vr-stats">
                    <div class="vr-card vr-pad vr-stat"><span class="vr-mute">Total vendido</span><strong>{{ $money($summary['total_cents']) }}</strong></div>
                    <div class="vr-card vr-pad vr-stat"><span class="vr-mute">Ventas</span><strong>{{ $summary['sales'] }}</strong></div>
                    <div class="vr-card vr-pad vr-stat"><span class="vr-mute">Velas vendidas</span><strong>{{ $summary['pieces'] }}</strong></div>
                    @foreach ($summary['by_method'] as $label => $row)
                        <div class="vr-card vr-pad vr-stat">
                            <span class="vr-mute">{{ $label === 'Tarjeta' ? 'Terminal' : $label }} · {{ $row['count'] }}</span>
                            <strong>{{ $money($row['cents']) }}</strong>
                        </div>
                    @endforeach
                </div>

                @if ($summary['voided'])
                    <p class="vr-mute">{{ $summary['voided'] }} {{ $summary['voided'] === 1 ? 'venta anulada' : 'ventas anuladas' }} (no cuentan en el total).</p>
                @endif

                <table class="vr-table">
                    <thead><tr><th>Vela</th><th class="num">Piezas</th><th class="num">Importe</th></tr></thead>
                    <tbody>
                        @forelse ($summary['items'] as $label => $row)
                            <tr><td>{{ $label }}</td><td class="num">{{ $row['quantity'] }}</td><td class="num">{{ $money($row['cents']) }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="vr-mute">Sin ventas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif (! $event)
            {{-- Sin evento abierto --}}
            <div class="vr-grid">
                <form wire:submit="openEvent" class="vr-card vr-pad" style="display:grid;gap:.75rem;max-width:520px">
                    <h2 style="font-size:1.35rem;font-weight:900;letter-spacing:-.02em">Abrir evento</h2>
                    <p class="vr-mute">Las ventas quedan juntas bajo este nombre y al cerrar ves el resumen.</p>
                    <input type="text" class="vr-input" wire:model="eventName" placeholder="Bazar Navidad 2 y 3 dic" maxlength="120" required>
                    @error('eventName') <p class="vr-danger">{{ $message }}</p> @enderror
                    <button type="submit" class="vr-charge">Abrir caja</button>
                </form>

                @if ($this->pastEvents->isNotEmpty())
                    <div class="vr-card vr-pad">
                        <h3 style="font-weight:800;margin-bottom:.5rem">Eventos anteriores</h3>
                        @foreach ($this->pastEvents as $past)
                            <button type="button" class="vr-line" style="width:100%;text-align:left" wire:click="showSummary({{ $past->id }})">
                                <span><strong>{{ $past->name }}</strong><br><span class="vr-mute">{{ $past->opened_at->format('d/m/Y') }}</span></span>
                                <span class="vr-mute">Ver resumen</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            {{-- Caja abierta --}}
            <div class="vr-between vr-card vr-pad" style="margin-bottom:1rem">
                <div>
                    <p class="vr-mute">Evento abierto desde {{ $event->opened_at->format('d/m H:i') }}</p>
                    <h2 style="font-size:1.25rem;font-weight:900;letter-spacing:-.02em">{{ $event->name }}</h2>
                </div>
                <div class="vr-row">
                    <button type="button" class="vr-ghost" wire:click="showSummary({{ $event->id }})">Resumen</button>
                    <button type="button" class="vr-ghost vr-danger" wire:click="closeEvent" wire:confirm="¿Cerrar el evento? Ya no podrás registrar ventas en él.">Cerrar evento</button>
                </div>
            </div>

            <div class="vr-grid">
                <section style="display:grid;gap:.75rem;min-width:0">
                    <input type="search" class="vr-input" wire:model.live.debounce.250ms="search" placeholder="Buscar vela…" aria-label="Buscar vela">
                    <div class="vr-chips" role="group" aria-label="Categorías">
                        <button type="button" class="vr-chip" aria-pressed="{{ $categoryId === null ? 'true' : 'false' }}" wire:click="$set('categoryId', null)">Todas</button>
                        @foreach ($this->categories as $category)
                            <button type="button" class="vr-chip" aria-pressed="{{ $categoryId === $category->id ? 'true' : 'false' }}" wire:click="$set('categoryId', {{ $category->id }})">{{ $category->name }}</button>
                        @endforeach
                    </div>

                    <div class="vr-products">
                        @forelse ($this->products as $product)
                            <button type="button" class="vr-card vr-product" wire:key="p-{{ $product->id }}" wire:click="pick({{ $product->id }})">
                                @if ($product->image)
                                    <img src="{{ asset('storage/'.$product->image) }}" alt="" class="vr-thumb" loading="lazy" width="300" height="300">
                                @else
                                    <span class="vr-thumb" aria-hidden="true">{{ mb_substr($product->name, 0, 1) }}</span>
                                @endif
                                <span class="vr-product-body">
                                    <span class="vr-name">{{ $product->name }}</span>
                                    <span class="vr-price">{{ $money($product->unitPriceCents($product->hasSizeOptions() ? $this->sizes->first()?->name : null)) }}{{ $product->hasSizeOptions() ? '+' : '' }}</span>
                                </span>
                            </button>
                        @empty
                            <p class="vr-mute">No hay velas con ese nombre.</p>
                        @endforelse
                    </div>
                </section>

                <aside class="vr-ticket">
                    <div class="vr-card vr-pad" style="display:grid;gap:.75rem">
                        <div class="vr-between">
                            <h3 style="font-weight:900">Ticket</h3>
                            @if ($cart)
                                <button type="button" class="vr-mute" wire:click="clearCart">Vaciar</button>
                            @endif
                        </div>

                        <div>
                            @forelse ($cart as $key => $line)
                                <div class="vr-line" wire:key="c-{{ md5($key) }}">
                                    <div>
                                        <strong>{{ $line['name'] }}</strong>
                                        <div class="vr-mute">{{ implode(' · ', array_filter([$line['scent'], $line['size'], $line['option'] ?? null])) }}</div>
                                        <div class="vr-mute">{{ $money($line['unit_cents']) }} c/u</div>
                                    </div>
                                    <div style="display:grid;justify-items:end;gap:.25rem">
                                        <span class="vr-price">{{ $money($line['unit_cents'] * $line['quantity']) }}</span>
                                        <span class="vr-qty">
                                            <button type="button" wire:click="changeQuantity(@js($key), -1)" aria-label="Quitar una">−</button>
                                            <strong style="min-width:1.5rem;text-align:center">{{ $line['quantity'] }}</strong>
                                            <button type="button" wire:click="changeQuantity(@js($key), 1)" aria-label="Agregar una">+</button>
                                        </span>
                                    </div>
                                </div>
                            @empty
                                <p class="vr-mute" style="padding:1rem 0">Toca una vela para agregarla.</p>
                            @endforelse
                        </div>

                        <div class="vr-between">
                            <span class="vr-mute">Total</span>
                            <span class="vr-total">{{ $money($this->totalCents) }}</span>
                        </div>

                        <div class="vr-methods" role="group" aria-label="Forma de pago">
                            @foreach ($this->paymentMethods() as $value => $label)
                                <button type="button" class="vr-method" aria-pressed="{{ $method === $value ? 'true' : 'false' }}" wire:click="$set('method', '{{ $value }}')">{{ $label }}</button>
                            @endforeach
                        </div>

                        @if ($method !== 'efectivo')
                            <input type="text" class="vr-input" wire:model="reference" maxlength="100" placeholder="{{ $method === 'tarjeta' ? 'Autorización del ticket (opcional)' : 'Referencia (opcional)' }}">
                        @endif

                        <button type="button" class="vr-charge" wire:click="charge" wire:loading.attr="disabled" wire:target="charge" @disabled(! $cart)>
                            Cobrado {{ $money($this->totalCents) }}
                        </button>
                        @if ($method === 'tarjeta' && $cart)
                            <p class="vr-mute">Cobra {{ $money($this->totalCents) }} en la terminal y luego toca Cobrado.</p>
                        @endif
                    </div>

                    @if ($this->recentSales->isNotEmpty())
                        <div class="vr-card vr-pad">
                            <h3 style="font-weight:800">Últimas ventas</h3>
                            @foreach ($this->recentSales as $sale)
                                <div class="vr-line" wire:key="s-{{ $sale->id }}">
                                    <div @class(['vr-voided' => $this->isVoided($sale)])>
                                        <strong>{{ $sale->folio }}</strong> · {{ $money($sale->total_cents) }}
                                        <div class="vr-mute">{{ $sale->created_at->format('H:i') }} · {{ $sale->payments->first()?->method === \App\Enums\PaymentMethod::Tarjeta ? 'Terminal' : $sale->payments->first()?->method?->getLabel() }}</div>
                                    </div>
                                    @unless ($this->isVoided($sale))
                                        <button type="button" class="vr-mute vr-danger" wire:click="voidSale({{ $sale->id }})" wire:confirm="¿Anular la venta {{ $sale->folio }}?">Anular</button>
                                    @endunless
                                </div>
                            @endforeach
                        </div>
                    @endif
                </aside>
            </div>

            @if ($picking = $this->picking)
                @php($inCart = collect($cart)->where('product_id', $picking->id))
                {{-- Elegir aroma y tamaño; queda abierto para agregar varios --}}
                <div class="vr-sheet" wire:click.self="cancelPick" role="dialog" aria-modal="true" aria-labelledby="vr-pick-title">
                    <div class="vr-card vr-sheet-body" style="display:grid;gap:1rem">
                        <div class="vr-between">
                            <h3 id="vr-pick-title" style="font-size:1.2rem;font-weight:900">{{ $picking->name }}</h3>
                            <button type="button" class="vr-ghost" wire:click="cancelPick">{{ $inCart->isNotEmpty() ? 'Listo' : 'Cerrar' }}</button>
                        </div>

                        @if ($picking->hasSizeOptions())
                            <div>
                                <p class="vr-mute" style="margin-bottom:.4rem">Tamaño</p>
                                <div class="vr-options">
                                    @foreach ($this->sizes as $size)
                                        <button type="button" class="vr-option" aria-pressed="{{ $pickSize === $size->name ? 'true' : 'false' }}" wire:click="$set('pickSize', @js($size->name))">
                                            {{ $size->name }}<br><span class="vr-mute">{{ $money($picking->unitPriceCents($size->name)) }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div>
                            <p class="vr-mute" style="margin-bottom:.4rem">Aroma</p>
                            <div class="vr-options">
                                @foreach ($this->scents as $scent)
                                    <button type="button" class="vr-option" aria-pressed="{{ $pickScent === $scent ? 'true' : 'false' }}" wire:click="$set('pickScent', @js($scent))">{{ $scent }}</button>
                                @endforeach
                            </div>
                            @error('pickScent') <p class="vr-danger" style="margin-top:.4rem">{{ $message }}</p> @enderror
                        </div>

                        @if ($picking->hasOption())
                            <div>
                                <p class="vr-mute" style="margin-bottom:.4rem">{{ $picking->optionName() }}</p>
                                <div class="vr-options">
                                    @foreach ($picking->optionValues() as $value)
                                        <button type="button" class="vr-option" aria-pressed="{{ $pickOption === $value ? 'true' : 'false' }}" wire:click="$set('pickOption', @js($value))">{{ $value }}</button>
                                    @endforeach
                                </div>
                                @error('pickOption') <p class="vr-danger" style="margin-top:.4rem">{{ $message }}</p> @enderror
                            </div>
                        @endif

                        @if ($inCart->isNotEmpty())
                            <p class="vr-mute" role="status" aria-live="polite">
                                En el carrito:
                                <strong style="color:inherit">{{ $inCart->map(fn ($line) => trim($line['scent'].' '.($line['option'] ?? '')).' ×'.$line['quantity'])->join(', ') }}</strong>
                            </p>
                        @endif

                        <button type="button" class="vr-charge" wire:click="addToCart" @disabled(! $pickScent || ($picking->hasOption() && ! $pickOption))>
                            Agregar · {{ $money($picking->unitPriceCents($picking->hasSizeOptions() ? $pickSize : $picking->size)) }}
                        </button>
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>
