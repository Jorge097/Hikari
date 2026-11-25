<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;

// Feed para el catálogo de Meta (Facebook e Instagram Shop)
class MetaCatalogController extends Controller
{
    private const DEFAULT_DESCRIPTION = 'Vela artesanal Hikari de excelente calidad.';

    public function __invoke(): Response
    {
        $products = Product::query()
            ->where('is_active', true)
            ->whereNotNull('image')
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with('category:id,name')
            ->orderBy('id')
            ->get(['id', 'category_id', 'name', 'slug', 'description', 'price', 'image']);

        $items = $products->map(fn (Product $product) => $this->item($product))->implode('');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<rss xmlns:g="http://base.google.com/ns/1.0" version="2.0"><channel>'."\n"
            .'<title>Hikari Candles And Co.</title>'."\n"
            .'<link>'.$this->e(url('/')).'</link>'."\n"
            .'<description>Catálogo oficial de velas artesanales Hikari</description>'."\n"
            .$items
            .'</channel></rss>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function item(Product $product): string
    {
        $description = trim(strip_tags((string) $product->description)) ?: self::DEFAULT_DESCRIPTION;

        $fields = [
            'g:id' => $product->id,
            'g:title' => $product->name,
            'g:description' => $description,
            'g:link' => route('products.show', $product->slug),
            'g:image_link' => asset('storage/'.ltrim($product->image, '/')),
            'g:brand' => 'Hikari',
            'g:condition' => 'new',
            // Se hacen sobre pedido: siempre disponibles
            'g:availability' => 'in stock',
            'g:price' => number_format((float) $product->price, 2, '.', '').' MXN',
            'g:product_type' => $product->category?->name,
        ];

        $body = collect($fields)
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value, $tag) => "<{$tag}>".$this->e((string) $value)."</{$tag}>")
            ->implode("\n");

        return "<item>\n{$body}\n</item>\n";
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
