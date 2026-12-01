<?php

namespace App\Filament\Admin\Resources\Orders\Tables;

use App\Enums\DeliveryMethod;
use App\Enums\OrderOrigin;
use App\Enums\OrderStatus;
use App\Filament\Admin\Support\SalesFilters;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('folio')
                    ->label('Folio')
                    ->searchable()
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('id', $direction)),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->searchable(),
                TextColumn::make('origin')
                    ->label('Origen')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge(),
                TextColumn::make('delivery')
                    ->label('Entrega')
                    ->state(fn ($record) => $record->delivery_method === DeliveryMethod::Recoger
                        ? $record->pickupBranch?->name
                        : $record->delivery_method?->getLabel())
                    ->placeholder('—'),
                TextColumn::make('total_cents')
                    ->label('Total')
                    ->money(fn ($record) => $record->currency, divideBy: 100)
                    ->sortable(),
                TextColumn::make('paid_at')
                    ->label('Pagado')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('pickupBranch'))
            ->defaultSort('id', 'desc')
            ->filtersFormColumns(2)
            ->filters([
                SalesFilters::salesMonth(),
                SalesFilters::paidRange(),
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(OrderStatus::class),
                SelectFilter::make('origin')
                    ->label('Origen')
                    ->options(OrderOrigin::class),
                SelectFilter::make('pickup_branch_id')
                    ->label('Recoge en')
                    ->relationship('pickupBranch', 'name'),
                Filter::make('to_collect')
                    ->label('Por cobrar (entregados sin pago completo)')
                    ->toggle()
                    ->query(fn ($query) => $query->toCollect()),
            ])
            ->recordActions([
                ViewAction::make()->hidden(fn ($record) => auth()->user()->can('update', $record)),
                EditAction::make(),
            ]);
    }
}
