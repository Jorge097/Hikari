<?php

namespace App\Filament\Admin\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category_id')
                    ->relationship('category', 'name')
                    ->label('Categoría')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('name')
                    ->label('Nombre')
                    ->required(),
                TextInput::make('slug')
                    ->label('Clave')
                    ->required(),
                Textarea::make('description')
                    ->label('Descripción')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('price')
                    ->label('Precio')
                    ->required()
                    ->numeric()
                    ->prefix('$')
                    ->suffix('MXN'),
                TextInput::make('size')
                    ->label('Tamaño'),
                Select::make('scents')
                    ->relationship('scents', 'name')
                    ->label('Aromas propios')
                    ->helperText('Vacío = se ofrecen todos los aromas activos.')
                    ->multiple()
                    ->preload()
                    ->searchable(),
                TextInput::make('option_label')
                    ->label('Opción a elegir')
                    ->placeholder('Color')
                    ->maxLength(40)
                    ->requiredWith('option_values'),
                TagsInput::make('option_values')
                    ->label('Valores de la opción')
                    ->placeholder('Blanco, Verde…')
                    ->requiredWith('option_label')
                    ->nestedRecursiveRules(['max:100']),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->helperText('Si está apagado, no aparece en la tienda.')
                    ->default(true),
                Toggle::make('tracks_stock')
                    ->label('Lleva inventario')
                    ->helperText('Apágalo en productos bajo pedido o personalizados.')
                    ->default(true),
                // is_seasonal = sale en "destacados" del inicio
                Toggle::make('is_seasonal')
                    ->label('Destacado en inicio')
                    ->default(false),
                FileUpload::make('image')
                    ->label('Imagen')
                    ->image()
                    // Sin SVG: puede llevar código y se sirve desde el mismo dominio
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->disk('public')
                    ->directory('products')
                    ->visibility('public')
                    ->required(),
            ]);
    }
}
