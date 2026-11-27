<?php

namespace App\Filament\Admin\Pages;

use App\Models\Category;
use BackedEnum;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Computed;

// QR imprimible para bazares, locales y tarjetas
class CodigoQr extends Page
{
    protected string $view = 'filament.admin.pages.codigo-qr';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?string $navigationLabel = 'Código QR';

    protected static ?string $title = 'Código QR';

    protected static ?string $slug = 'codigo-qr';

    protected static ?int $navigationSort = 0;

    // Clave de destino: inicio, catalogo o categoría
    public string $target = 'inicio';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    /** @return array<string, array{label: string, url: string}> */
    #[Computed]
    public function targets(): array
    {
        $targets = [
            'inicio' => ['label' => 'Tienda (inicio)', 'url' => url('/')],
            'catalogo' => ['label' => 'Catálogo completo', 'url' => route('velas')],
        ];

        foreach (Category::where('is_active', true)->orderBy('sort')->get(['id', 'name', 'slug']) as $category) {
            $targets['categoria-'.$category->id] = [
                'label' => $category->name,
                'url' => route('velas', ['category' => $category->slug]),
            ];
        }

        return $targets;
    }

    #[Computed]
    public function url(): string
    {
        return ($this->targets[$this->target] ?? $this->targets['inicio'])['url'];
    }

    // SVG como data URI (sin HTML crudo); corrección M aguanta impresión y pantallas
    #[Computed]
    public function qr(): string
    {
        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'svgUseFillAttributes' => true,
        ])))->render($this->url);
    }
}
