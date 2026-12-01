<?php

namespace App\Actions;

use Filament\Forms;
use Filament\Tables\Actions\Action;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\MaxWidth;

class ViewAffiliateAction
{
    public static function make(): Action
    {
        return Action::make('view_affiliate')
            ->button()
            ->label('Comissões e taxas')
            ->hiddenLabel()
            ->tooltip('Ver afiliado')
            ->icon('uni-info-circle-o')
            ->color('primary')
            ->requiresConfirmation()

            ->modalDescription('')
            ->modalIcon('uni-info-circle-o')
            ->modalCancelActionLabel('Close')
            ->modalSubmitAction(Action::make('null')->extraAttributes(['style' => 'display:none']))
            ->modalAlignment(Alignment::Center)
            ->modalWidth(MaxWidth::Large)

            ->form([
                Forms\Components\TextInput::make('value_cpa')
                    ->label('CPA:')
                    ->prefix('$')
                    ->minValue(0)
                    ->numeric()
                    ->disabled()
                    ->required()
                    ->hintIcon(
                        'heroicon-m-question-mark-circle',
                        tooltip: 'Commission for the first deposit of each user that the affiliate brings.'
                    ),
                Forms\Components\TextInput::make('baseline')
                    ->label('Valor base:')
                    ->prefix('$')
                    ->minValue(0)
                    ->numeric()
                    ->disabled()
                    ->hintIcon(
                        'heroicon-m-question-mark-circle',
                        tooltip: 'The minimum deposit amount for the affiliate to receive the CPA.'
                    ),
                Forms\Components\TextInput::make('revshare')
                    ->label('Revenue share:')
                    ->prefix('%')
                    ->minValue(5)
                    ->maxValue(100)
                    ->numeric()
                    ->disabled()
                    ->hintIcon(
                        'heroicon-m-question-mark-circle',
                        tooltip: 'Percentual de participação no lucro ou na perda da pessoa indicada.'
                    ),
                Forms\Components\TextInput::make('cpa_chance')
                    ->label('Chance de CPA')
                    ->prefix('%')
                    ->minValue(0)
                    ->maxValue(100)
                    ->numeric()
                    ->disabled()
                    ->hintIcon(
                        'heroicon-m-question-mark-circle',
                        tooltip: 'Chance de o afiliado ser comissionado. Para comissionar sempre, defina 100.'
                    ),
                Forms\Components\TextInput::make('rev_fake')
                    ->prefix('%')
                    ->label('Revenue share simulado')
                    ->minValue(0)
                    ->maxValue(100)
                    ->numeric()
                    ->disabled()
                    ->hintIcon(
                        'heroicon-m-question-mark-circle',
                        tooltip: 'Este valor será somado ao revenue share real.'
                    ),

            ])

            ->mountUsing(function ($form, $record) {
                $form->fill([
                    'value_cpa' => $record->value_cpa,
                    'baseline' => $record->baseline,
                    'revshare' => $record->referPercent,
                    'cpa_chance' => $record->cpa_chance,
                    'rev_fake' => $record->referFake,
                ]);
            })

            ->action(function ($record, $data): void {});
    }
}
