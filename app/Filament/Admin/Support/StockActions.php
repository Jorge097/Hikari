<?php

namespace App\Filament\Admin\Support;

use App\Enums\StockMovementType;
use App\Models\Scent;
use App\Models\Stock;
use App\Services\Inventory\InsufficientStockException;
use App\Services\Inventory\StockService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;

// Acciones y columnas de existencias compartidas por Sucursales y Productos
class StockActions
{
    public const MODES = [
        'entrada' => 'Entrada: sumar piezas que llegaron',
        'salida' => 'Salida: restar (merma, rotura, regalo)',
        'conteo' => 'Conteo físico: dejar la cantidad exacta',
    ];

    // rojo = agotado, ámbar = debajo del mínimo, verde = bien
    public static function color(?int $quantity, ?int $threshold = null): string
    {
        $threshold ??= (int) config('inventory.low_stock_threshold');

        return match (true) {
            ($quantity ?? 0) <= 0 => 'danger',
            $quantity < $threshold => 'warning',
            default => 'success',
        };
    }

    public static function quantityColumn(): TextColumn
    {
        return TextColumn::make('quantity')
            ->label('Existencia')
            ->badge()
            ->color(fn (Stock $record) => self::color($record->quantity, $record->threshold()))
            ->sortable();
    }

    public static function minColumn(): TextColumn
    {
        return TextColumn::make('min_stock')
            ->label('Mínimo')
            ->placeholder('Global ('.config('inventory.low_stock_threshold').')');
    }

    public static function scentSelect(): Select
    {
        return Select::make('scent_id')
            ->label('Aroma')
            ->options(fn () => Scent::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
            ->searchable()
            ->required();
    }

    // Color (u otra opción) solo si el producto la tiene
    public static function optionSelect(Closure $product): Select
    {
        $values = fn (Get $get) => $product($get)?->optionValues() ?? [];

        return Select::make('option')
            ->label(fn (Get $get) => $product($get)?->option_label ?: 'Opción')
            ->options(fn (Get $get) => array_combine($values($get), $values($get)) ?: [])
            ->visible(fn (Get $get) => (bool) $product($get)?->hasOption())
            ->required(fn (Get $get) => (bool) $product($get)?->hasOption())
            ->in(fn (Get $get) => $values($get));
    }

    public static function optionColumn(): TextColumn
    {
        return TextColumn::make('option')->label('Color / opción')->placeholder('—')->searchable()->sortable();
    }

    public static function initialFields(): array
    {
        return [
            TextInput::make('quantity')->label('Stock inicial')->integer()->minValue(0)->maxValue(100000)->default(0)->required(),
            TextInput::make('min_stock')->label('Mínimo (opcional)')->integer()->minValue(0)->maxValue(100000)
                ->helperText('Vacío = '.config('inventory.low_stock_threshold').' piezas.'),
        ];
    }

    public static function adjust(): Action
    {
        return Action::make('adjust')
            ->label('Ajustar stock')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->modalHeading(fn (Stock $record) => 'Ajustar '.$record->label())
            ->modalDescription(fn (Stock $record) => "Existencia actual: {$record->quantity}. Cada ajuste queda en el historial.")
            ->modalSubmitActionLabel('Guardar ajuste')
            ->schema([
                Select::make('mode')
                    ->label('Tipo de ajuste')
                    ->options(self::MODES)
                    ->default('entrada')
                    ->live()
                    ->required(),
                TextInput::make('quantity')
                    ->label(fn (Get $get) => $get('mode') === 'conteo' ? 'Cantidad contada' : 'Piezas')
                    ->integer()
                    ->minValue(fn (Get $get) => $get('mode') === 'conteo' ? 0 : 1)
                    ->maxValue(100000)
                    ->required(),
                TextInput::make('reason')
                    ->label('Motivo')
                    ->maxLength(255)
                    ->required(fn (Get $get) => $get('mode') === 'salida'),
            ])
            ->action(function (Stock $record, array $data, Action $action) {
                $service = app(StockService::class);
                $quantity = (int) $data['quantity'];
                $reason = $data['reason'] ?? null;
                [$branch, $product, $scent, $user, $option] = [$record->branch, $record->product, $record->scent, auth()->user(), $record->option];

                try {
                    match ($data['mode']) {
                        'entrada' => $service->move($branch, $product, $scent, StockMovementType::Entrada, $quantity, $reason, user: $user, option: $option),
                        'salida' => $service->move($branch, $product, $scent, StockMovementType::Ajuste, -$quantity, $reason, user: $user, option: $option),
                        'conteo' => $service->setCount($branch, $product, $scent, $quantity, $reason, $user, $option),
                    };
                } catch (InsufficientStockException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                    $action->halt();
                }

                Notification::make()->title('Stock actualizado')->body('Quedan '.$record->refresh()->quantity.' piezas.')->success()->send();
            });
    }

    // El mínimo no es stock: se edita directo
    public static function editMin(): Action
    {
        return Action::make('edit_min')
            ->label('Mínimo')
            ->icon(Heroicon::OutlinedBellAlert)
            ->color('gray')
            ->modalHeading(fn (Stock $record) => 'Mínimo de '.$record->label())
            ->fillForm(fn (Stock $record) => ['min_stock' => $record->min_stock])
            ->schema([
                TextInput::make('min_stock')->label('Avisar cuando queden menos de')->integer()->minValue(0)->maxValue(100000)
                    ->helperText('Vacío = '.config('inventory.low_stock_threshold').' piezas.'),
            ])
            ->action(fn (Stock $record, array $data) => $record->update(['min_stock' => filled($data['min_stock']) ? (int) $data['min_stock'] : null]));
    }

    // Solo con existencia en 0; el historial se conserva
    public static function remove(): Action
    {
        return Action::make('remove')
            ->label('Quitar')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Quitar de la sucursal')
            ->action(function (Stock $record, Action $action) {
                if ($record->quantity > 0) {
                    Notification::make()
                        ->title('Aún tiene existencias')
                        ->body("Quedan {$record->quantity} piezas. Primero haz un ajuste a 0.")
                        ->danger()
                        ->send();
                    $action->halt();
                }

                $record->delete();
                Notification::make()->title('Quitado de la sucursal')->success()->send();
            });
    }

    // Alta de la combinación con stock inicial opcional
    public static function addInitial(int $branchId, int $productId, array $data): void
    {
        $key = ['branch_id' => $branchId, 'product_id' => $productId, 'scent_id' => (int) $data['scent_id'], 'option' => trim((string) ($data['option'] ?? ''))];

        if (Stock::query()->where($key)->exists()) {
            Notification::make()->title('Esa combinación ya existe')->body('Usa "Ajustar stock" en su renglón.')->warning()->send();

            return;
        }

        $stock = Stock::create($key + ['min_stock' => filled($data['min_stock'] ?? null) ? (int) $data['min_stock'] : null]);

        if (($quantity = (int) $data['quantity']) > 0) {
            app(StockService::class)->move($stock->branch, $stock->product, $stock->scent, StockMovementType::Entrada, $quantity, 'Stock inicial', user: auth()->user(), option: $stock->option);
        }

        Notification::make()->title('Agregado: '.$stock->label())->success()->send();
    }
}
