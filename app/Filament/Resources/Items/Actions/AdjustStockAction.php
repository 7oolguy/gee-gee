<?php

namespace App\Filament\Resources\Items\Actions;

use App\Models\Item;
use App\Stock;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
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
                    ->required(),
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
}
