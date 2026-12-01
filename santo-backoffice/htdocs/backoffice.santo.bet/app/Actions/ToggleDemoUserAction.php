<?php

namespace App\Actions;

use App\Models\AuditLog;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Alignment;

class ToggleDemoUserAction
{
    public static function make(): Action
    {
        return Action::make('togle_user_demo')
            ->icon('heroicon-m-user')
            ->label('Trocar para conta demo')
            ->requiresConfirmation()
            ->visible(fn($record) => $record->user_demo == false)


            ->modalHeading('Trocar para conta demo')
            ->modalDescription('Ao ativar a conta demo, o jogador só poderá jogar os jogos da PG Soft.')
            ->modalAlignment(Alignment::Center)

            ->action(function ($record): void {
                try {
                    $record->user_demo = 1;
                    $record->save();

                    AuditLog::create([
                        'user_id' => auth()->user()->id,
                        'user_email' => auth()->user()->email,
                        'user_modified' => $record->email,
                        'message' => 'Usuário definido como demo',
                        'type' => 'admin',
                    ]);

                    Notification::make()
                        ->success()
                        ->title('Usuário definido como demo')
                        ->send();
                } catch (\Exception $e) {
                    Notification::make()
                        ->danger()
                        ->title('Erro ao alterar o tipo de conta')
                        ->body('Tente novamente.')
                        ->send();
                }
            });
    }
}
