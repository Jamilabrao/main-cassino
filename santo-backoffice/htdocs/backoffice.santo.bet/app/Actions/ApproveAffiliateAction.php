<?php

namespace App\Actions;

use App\Models\AuditLog;
use Filament\Forms;
use App\Models\User;
use Filament\Tables\Actions\Action;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\MaxWidth;
use Filament\Notifications\Notification;

class ApproveAffiliateAction
{
    public static function make(): Action
    {
        return Action::make('approve_access')
            ->button()
            ->label('Aprovar acesso')
            ->hiddenLabel()
            ->tooltip('Aprovar acesso')
            ->icon('heroicon-m-check')
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn($record) => $record->status == 'pending')

            ->modalIcon('heroicon-m-check')
            ->modalSubmitActionLabel('Aprovar acesso')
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
                $user = User::find($record->user_id);
                if ($user) {
                    $form->fill([
                        'value_cpa' => $user->value_cpa,
                        'baseline' => $user->baseline,
                        'revshare' => $user->referPercent,
                        'cpa_chance' => $user->cpa_chance,
                        'rev_fake' => $user->referFake,
                    ]);
                }
            })

            ->action(function ($record, $data): void {

                try {
                    $user = User::find($record->user_id);
                    if ($user) {
                        $record->status = 'approved';
                        $record->save();

                        $user->update([
                            'affiliate' => true,
                            'value_cpa' => $data['value_cpa'],
                            'baseline'  => $data['baseline'],
                            'referPercent'  => $data['revshare'],
                            'cpa_chance'    => $data['cpa_chance'],
                            'referFake'     => $data['rev_fake']
                        ]);

                        AuditLog::create([
                            'user_id' => auth()->user()->id,
                            'user_email' => auth()->user()->email,
                            'user_modified' => $record->user_email,
                            'message' => 'Afiliado aprovado',
                            'type' => 'admin',
                        ]);

                        Notification::make()
                            ->title('Acesso aprovado')
                            ->body("O acesso do usuário com o e-mail {$record->user_email} foi aprovado.")
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Erro ao aprovar')
                            ->body("Não foi encontrado um usuário com o e-mail {$record->user_email}.")
                            ->danger()
                            ->send();
                    }
                } catch (\Exception $e) {
                    Notification::make()
                        ->title('Erro ao aprovar')
                        ->body("Não foi possível aprovar esta solicitação.")
                        ->danger()
                        ->send();
                }
            });
    }
}
