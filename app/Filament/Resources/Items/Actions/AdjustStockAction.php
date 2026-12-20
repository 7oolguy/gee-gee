<?php

namespace App\Filament\Resources\Items\Actions;

use App\Models\Item;
use App\Stock;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

/** Manual stock correction; all rules live in App\Stock, this only collects input. */
class AdjustStockAction
{
    public static function make(): Action
    {
        return Action::make('adjustStock')
            ->label('Ajustar estoque')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('warning')
            ->modalHeading('Ajustar estoque')
            ->modalDescription('Para perdas, brindes ou contagem. Compras e vendas já movimentam o estoque sozinhas.')
            ->schema([
                ToggleButtons::make('mode')
                    ->label('Tipo de ajuste')
                    ->options(['set' => 'Nova quantidade', 'delta' => 'Somar / subtrair'])
                    ->default('set')
                    ->inline()
                    ->live()
                    ->required(),
                TextInput::make('amount')
                    ->label(fn (callable $get): string => $get('mode') === 'delta' ? 'Variação (use negativo para subtrair)' : 'Nova quantidade')
                    ->numeric()
                    ->integer()
                    ->live(debounce: 300)
                    ->required(),
                Text::make(fn (Get $get, ?Item $record): string => self::resultLabel(self::resultingQuantity((int) $record?->quantity, $get('mode'), $get('amount'))))
                    ->color(fn (Get $get, ?Item $record): string => (self::resultingQuantity((int) $record?->quantity, $get('mode'), $get('amount')) ?? 0) < 0 ? 'danger' : 'gray')
                    ->weight('semibold'),
                TextInput::make('reason')
                    ->label('Motivo')
                    ->required()
                    ->maxLength(255)
                    ->datalist(['Contagem física', 'Perda', 'Estoque inicial', 'Avaria', 'Devolução']),
            ])
            ->action(function (array $data, Item $record, $livewire): void {
                try {
                    $data['mode'] === 'delta'
                        ? Stock::adjust($record, (int) $data['amount'], $data['reason'])
                        : Stock::adjustTo($record, (int) $data['amount'], $data['reason']);
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

                    return;
                }

                Notification::make()->success()->title('Estoque ajustado')->send();

                if (method_exists($livewire, 'refreshFormData')) {
                    $livewire->refreshFormData(['quantity']);
                }
            });
    }

    /**
     * Quantity the item would have after the adjustment: the typed value in "set" mode, current plus
     * the (signed) variation in "delta" mode. Null while nothing valid has been typed.
     */
    public static function resultingQuantity(int $current, ?string $mode, mixed $amount): ?int
    {
        if (! is_numeric($amount)) {
            return null;
        }

        return $mode === 'delta' ? $current + (int) $amount : (int) $amount;
    }

    private static function resultLabel(?int $quantity): string
    {
        return match (true) {
            $quantity === null => 'Informe a quantidade para ver o resultado.',
            $quantity < 0 => "Ficaria com {$quantity} unidades: o estoque não pode ficar negativo.",
            default => "Fica com {$quantity} ".($quantity === 1 ? 'unidade' : 'unidades').'.',
        };
    }
}
