<?php

namespace App\Actions;

use App\Models\AuditLog;
use Filament\Forms;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\MaxWidth;
use Filament\Notifications\Notification;

class ToggleAffiliateUserAction
{
    public static function make(): Action
    {
        return Action::make('toggle_affiliate')
            ->icon('uni-user-arrows-o')
            ->color(
                fn($record) => $record->affiliate
                    ? 'warning'
                    : 'success'
            )

            ->label(
                fn($record) => $record->affiliate
                    ? 'Remover afiliação'
                    : 'Tornar afiliado'
            )
            ->modalHeading(
                fn($record) => $record->affiliate
                    ? 'Remover afiliação'
                    : 'Tornar afiliado'
            )

            ->requiresConfirmation()
            ->modalIcon(
                fn($record) => $record->affiliate
                    ? 'heroicon-m-x-mark'
                    : 'heroicon-m-check'
            )
            ->modalSubmitActionLabel(
                fn($record) => $record->affiliate
                    ? 'Remover afiliação'
                    : 'Afiliar'
            )
            ->modalAlignment(Alignment::Center)
            ->modalWidth(MaxWidth::Large)
            ->modalDescription('Estas são as comissões atuais. Altere se necessário:')

            ->form([
                Forms\Components\TextInput::make('value_cpa')
                    ->label('CPA:')
                    ->prefix('$')
                    ->minValue(0)
                    ->numeric()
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
                    ->hintIcon(
                        'heroicon-m-question-mark-circle',
                        tooltip: 'The minimum deposit amount for the affiliate to receive the CPA.'
                    ),
                Forms\Components\TextInput::make('revshare')
                    ->label('Revenue share:')
                    ->prefix('%')
                    ->minValue(0)
                    ->maxValue(100)
                    ->numeric()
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

            ->action(function ($record, $data): void {

                try {
                    $user = User::find($record->id);
                    if ($user) {

                        $user->update([
                            'affiliate' => !$user->affiliate,
                            'value_cpa' => $data['value_cpa'],
                            'baseline'  => $data['baseline'],
                            'referPercent'  => $data['revshare'],
                            'cpa_chance'    => $data['cpa_chance'],
                            'referFake'     => $data['rev_fake']
                        ]);

                        AuditLog::create([
                            'user_id' => auth()->user()->id,
                            'user_email' => auth()->user()->email,
                            'user_modified' => $record->email,
                            'message' => 'Usuário' . ($record->affiliate ? ' deixou de ser afiliado' : ' definido como afiliado'),
                            'type' => 'admin',
                        ]);

                        Notification::make()
                            ->title('Usuário' . ($record->affiliate ? ' deixou de ser afiliado' : ' definido como afiliado'))
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Erro ao alterar a conta')
                            ->body('Tente novamente.')
                            ->danger()
                            ->send();
                    }
                } catch (\Exception $e) {
                    Notification::make()
                        ->title('Erro ao processar')
                        ->body("Unable to perform this request.")
                        ->danger()
                        ->send();
                }
            });
    }
}
