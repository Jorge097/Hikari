<?php

namespace App\Filament\Admin\Resources\Products\RelationManagers;

use App\Filament\Admin\Support\StockActions;
use App\Models\Branch;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

// Existencia del producto por sucursal y aroma, agrupada por sucursal
class StocksRelationManager extends RelationManager
{
    protected static string $relationship = 'stocks';

    protected static ?string $title = 'Existencias por sucursal y aroma';

    protected static ?string $modelLabel = 'existencia';

    // Bajo pedido no lleva inventario
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->tracks_stock && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['branch', 'scent', 'product']))
            ->columns([
                TextColumn::make('scent.name')->label('Aroma')->searchable()->sortable(),
                StockActions::optionColumn(),
                StockActions::quantityColumn(),
                StockActions::minColumn(),
                TextColumn::make('updated_at')->label('Último cambio')->dateTime('d/m/Y H:i'),
            ])
            ->groups([Group::make('branch.name')->label('Sucursal')])
            ->defaultGroup('branch.name')
            ->filters([
                SelectFilter::make('branch_id')->label('Sucursal')->relationship('branch', 'name'),
            ])
            ->emptyStateHeading('Este producto no está en ninguna sucursal')
            ->headerActions([
                Action::make('add_branch')
                    ->label('Agregar a sucursal')
                    ->icon(Heroicon::OutlinedPlus)
                    ->schema([
                        Select::make('branch_id')
                            ->label('Sucursal')
                            ->options(fn () => Branch::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                            ->required(),
                        StockActions::scentSelect(),
                        StockActions::optionSelect(fn () => $this->getOwnerRecord()),
                        ...StockActions::initialFields(),
                    ])
                    ->action(fn (array $data) => StockActions::addInitial((int) $data['branch_id'], $this->getOwnerRecord()->id, $data)),
            ])
            ->recordActions([
                StockActions::adjust(),
                StockActions::editMin(),
                StockActions::remove(),
            ]);
    }
}
