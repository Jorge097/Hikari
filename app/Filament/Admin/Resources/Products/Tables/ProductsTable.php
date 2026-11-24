<?php

namespace App\Filament\Admin\Resources\Products\Tables;

use App\Models\Branch;
use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withAvailableStock())
            ->columns([
                TextColumn::make('category.name')
                    ->label('Categoría')
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable(),
                TextColumn::make('slug')
                    ->label('Clave')
                    ->searchable(),
                TextColumn::make('price')
                    ->label('Precio')
                    ->money('MXN')
                    ->sortable(),
                TextColumn::make('size')
                    ->label('Tamaño')
                    ->searchable(),
                // Suma de todos los aromas en sucursales activas
                TextColumn::make('stock_available')
                    ->label('Stock disponible')
                    ->badge()
                    ->state(fn (Product $record) => $record->tracks_stock ? (int) $record->stock_available : 'Bajo pedido')
                    ->color(fn (Product $record) => match (true) {
                        ! $record->tracks_stock => 'gray',
                        (int) $record->stock_available <= 0 => 'danger',
                        $record->low_stock_count > 0 => 'warning',
                        default => 'success',
                    })
                    ->sortable(),
                // Combinaciones aroma x sucursal debajo de su mínimo
                TextColumn::make('low_stock_count')
                    ->label('Existencias bajas')
                    ->state(fn (Product $record) => $record->tracks_stock ? (int) $record->low_stock_count : null)
                    ->badge()
                    ->color(fn ($state) => $state ? 'warning' : 'gray')
                    ->placeholder('—')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
                IconColumn::make('is_seasonal')
                    ->label('Destacado')
                    ->boolean()
                    ->toggleable(),
                ImageColumn::make('image')
                    ->label('Imagen'),
                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

            ])

            ->reorderable('sort')
            ->defaultSort('sort')
            ->filters([
                Filter::make('low_stock')
                    ->label('Con existencias bajas')
                    ->query(fn (Builder $query) => $query->lowStock()),
                Filter::make('out_of_stock')
                    ->label('Con existencias agotadas')
                    ->query(fn (Builder $query) => $query->outOfStock()),
                SelectFilter::make('branch')
                    ->label('Sucursal')
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $branchId) => $q->whereHas('stocks', fn (Builder $s) => $s->where('branch_id', $branchId)),
                    )),
                TernaryFilter::make('tracks_stock')
                    ->label('Inventario')
                    ->trueLabel('Lleva inventario')
                    ->falseLabel('Bajo pedido'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
