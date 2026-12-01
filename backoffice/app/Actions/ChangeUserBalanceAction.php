<?php

namespace App\Actions;

use App\Models\AuditLog;
use Filament\Notifications\Notification;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

class ChangeUserBalanceAction
{
    public static function make(): Action
    {
        return Action::make('change_user_balance')
            ->label('Alterar saldo')
            ->icon('uni-money-insert-o')
            ->color('success')

            ->modalIcon('uni-money-insert-o')
            ->modalHeading(fn($record) => new HtmlString("Alterar saldo de<br> {$record->email}"))
            ->modalSubmitActionLabel('Alterar')
            ->modalAlignment(Alignment::Center)
            ->modalWidth(MaxWidth::Large)

            ->form([
                Forms\Components\Grid::make(2)->schema([
                    Forms\Components\Placeholder::make('current_balance')
                        ->label('Saldo atual:')
                        ->content(fn($record) => '$' . number_format($record->wallet, 2, ',', '.')),
                    Forms\Components\Placeholder::make('expected_balance')
                        ->label('Saldo estimado:')
                        ->content(function ($record, $get) {
                            if ($get('amount') && $get('amount') != 0) {
                                $newAmount = $record->wallet + floatval($get('amount'));
                                $newAmount = '$' . number_format($newAmount, 2, ',', '.');
                            } else {
                                $newAmount = '-';
                            }
                            return new HtmlString(Blade::render(
                                '<span wire:loading.remove>' . $newAmount . '</span>' .
                                    '<x-filament::loading-indicator wire:loading class="h-5 w-5" />'
                            ));
                        }),
                ]),
                Forms\Components\TextInput::make('amount')
                    ->label('Valor:')
                    ->prefix('$')
                    ->placeholder('0,00')
                    ->step(0.10)
                    ->required()
                    ->numeric()
                    ->live()
                    ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Use a positive value to add and a negative value to subtract from the balance.'),
            ])
            ->action(function ($record, $data): void {
                try {
                    $record->wallet = $record->wallet + $data['amount'];
                    $record->save();

                    AuditLog::create([
                        'user_id' => auth()->user()->id,
                        'user_email' => auth()->user()->email,
                        'user_modified' => $record->email,
                        'message' => 'Modified real balance, managed value: $ ' . $data['amount'],
                        'type' => 'admin',
                    ]);


                    Notification::make()
                        ->title('Saldo alterado com sucesso')
                        ->success()
                        ->send();
                } catch (\Exception $e) {
                    Notification::make()
                        ->title('Ocorreu um erro ao alterar o saldo')
                        ->body('Tente novamente.')
                        ->danger()
                        ->send();
                }
            });
    }
}
