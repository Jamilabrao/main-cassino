<?php

namespace App\Actions;

use App\Models\AuditLog;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use App\Models\User;

class RejectAffiliateAction
{
    public static function make(): Action
    {
        return Action::make('reject_access')
            ->button()
            ->label('Recusar acesso')
            ->hiddenLabel()
            ->tooltip('Recusar acesso')
            ->icon('heroicon-m-x-mark')
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn($record) => $record->status == 'pending')
            ->action(function ($record): void {
                try {
                    $user = User::find($record->user_id);
                    if ($user) {
                        $record->status = 'rejected';
                        $record->save();

                        AuditLog::create([
                            'user_id' => auth()->user()->id,
                            'user_email' => auth()->user()->email,
                            'user_modified' => $record->user_email,
                            'message' => 'Affiliate Rejected',
                            'type' => 'admin',
                        ]);

                        Notification::make()
                            ->title('Acesso recusado')
                            ->body("O acesso do usuário com o e-mail {$record->user_email} foi recusado.")
                            ->danger()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Erro ao recusar')
                            ->body("Não foi encontrado um usuário com o e-mail {$record->user_email}.")
                            ->danger()
                            ->send();
                    }
                } catch (\Exception $e) {
                    Notification::make()
                        ->title('Erro ao aprovar')
                        ->body("It was not possible to refuse this request.")
                        ->danger()
                        ->send();
                }
            });
    }
}
