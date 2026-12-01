<?php

namespace App\Filament\Admin\Resources\Branches\RelationManagers;

use App\Filament\Admin\Support\StockActions;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

// Velas de la sucursal por aroma, con su existencia
class StocksRelationManager extends RelationManager
{
    protected static string $relationship = 'stocks';

    protected static ?string $title = 'Existencias';

    protected static ?string $modelLabel = 'existencia';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['product', 'scent', 'branch']))
            ->columns([
                TextColumn::make('product.name')->label('Producto')->searchable()->sortable(),
                TextColumn::make('scent.name')->label('Aroma')->searchable()->sortable(),
                StockActions::optionColumn(),
                StockActions::quantityColumn(),
                StockActions::minColumn(),
                TextColumn::make('updated_at')->label('Último cambio')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->defaultSort('quantity')
            ->filters([
                SelectFilter::make('product_id')->label('Producto')->relationship('product', 'name')->searchable(),
            ])
            ->emptyStateHeading('Sin velas en esta sucursal')
            ->emptyStateDescription('Usa "Agregar vela" cuando lleves producto al local.')
            ->headerActions([
                Action::make('add_product')
                    ->label('Agregar vela')
                    ->icon(Heroicon::OutlinedPlus)
                    ->schema([
                        Select::make('product_id')
                            ->label('Producto')
                            ->options(fn () => Product::query()->where('tracks_stock', true)->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->live()
                            ->required(),
                        StockActions::scentSelect(),
                        StockActions::optionSelect(fn (Get $get) => Product::find($get('product_id'))),
                        ...StockActions::initialFields(),
                    ])
                    ->action(fn (array $data) => StockActions::addInitial($this->getOwnerRecord()->id, (int) $data['product_id'], $data)),
            ])
            ->recordActions([
                StockActions::adjust(),
                StockActions::editMin(),
                StockActions::remove(),
            ]);
    }
}
