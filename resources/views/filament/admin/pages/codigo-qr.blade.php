<x-filament-panels::page>
    <style>
        .qr-wrap { display: grid; gap: 1.5rem; max-width: 40rem; }
        .qr-card { display: grid; justify-items: center; gap: .75rem; padding: 2rem; border-radius: 1.5rem; background: #fff; color: #171717; box-shadow: 0 1px 2px rgb(0 0 0 / .06), 0 12px 32px -12px rgb(0 0 0 / .18); }
        .qr-card img { width: min(18rem, 70vw); aspect-ratio: 1; image-rendering: pixelated; }
        .qr-brand { font-weight: 800; letter-spacing: .08em; text-transform: uppercase; font-size: .95rem; }
        .qr-url { font-size: .8rem; color: #525252; word-break: break-all; text-align: center; }
        .qr-actions { display: flex; flex-wrap: wrap; gap: .75rem; }
        @media print {
            body * { visibility: hidden !important; }
            .qr-card, .qr-card * { visibility: visible !important; }
            .qr-card { position: fixed; inset: 0; margin: auto; height: fit-content; box-shadow: none; }
            .qr-card img { width: 9cm; }
        }
    </style>

    <div class="qr-wrap">
        <label class="grid gap-1">
            <span class="text-sm font-medium">¿A dónde lleva el QR?</span>
            <select wire:model.live="target" class="fi-select-input rounded-lg border border-gray-300 bg-white px-3 py-2 dark:border-white/10 dark:bg-white/5">
                @foreach ($this->targets as $key => $option)
                    <option value="{{ $key }}">{{ $option['label'] }}</option>
                @endforeach
            </select>
        </label>

        <figure class="qr-card">
            <img src="{{ $this->qr }}" alt="Código QR a {{ $this->url }}" width="288" height="288">
            <figcaption class="grid gap-1 justify-items-center">
                <span class="qr-brand">Hikari Candles &amp; Co.</span>
                <span class="qr-url">{{ $this->url }}</span>
            </figcaption>
        </figure>

        <div class="qr-actions">
            <x-filament::button icon="heroicon-o-printer" x-on:click="window.print()">Imprimir</x-filament::button>
            <x-filament::button color="gray" icon="heroicon-o-arrow-down-tray" tag="a" :href="$this->qr" download="hikari-qr-{{ $target }}.svg">
                Descargar SVG
            </x-filament::button>
        </div>

        <p class="text-sm text-gray-500 dark:text-gray-400">
            Pruébalo con la cámara antes de imprimir. Usa el dominio de producción: en local apunta a {{ url('/') }}.
        </p>
    </div>
</x-filament-panels::page>
