<?php

namespace App\Actions;

use App\Models\AuditLog;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use App\Models\User;
use Filament\Forms;
use Filament\Support\Enums\Alignment;
use Illuminate\Support\Facades\Hash;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\HtmlString;

class DenyPaymentAction
{
    public static function make(): Action
    {
        return Action::make('deny_payment')
            ->button()
            ->hiddenLabel()
            ->tooltip('Recusar pagamento')
            ->icon('heroicon-m-x-mark')
            ->color('danger')
            ->modalIcon('heroicon-m-x-mark')
            ->modalHeading(fn($record) => new HtmlString("
                Recusar o saque de {$record->email}<br>
                Valor: R$ " . number_format($record->amount, 2, ',', '.') . "
            "))
            ->modalSubmitActionLabel('Recusar pagamento')
            ->modalAlignment(Alignment::Center)
            ->modalWidth(MaxWidth::Large)
            ->form([
                Forms\Components\TextInput::make('description')
                    ->label('Motivo:')
                    ->helperText('Será exibido para o usuário'),
                \App\Services\TwoFactorGuard::field(),
            ])
            ->action(function ($record, $data): void {
                if (!\App\Services\TwoFactorGuard::authorize($data['two_factor_code'] ?? null)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'two_factor_code' => 'Código 2FA inválido.',
                    ]);
                }

                $walletUser = User::where('email', $record->email)->first();

                if ($walletUser) {

                    if ($data['description']) {
                        $record->description = $data['description'];
                    }

                    $record->status = 420;

                    $walletUser->wallet += $record->amount;

                    $record->save();
                    $walletUser->save();

                    AuditLog::create([
                        'user_id' => auth()->user()->id,
                        'user_email' => auth()->user()->email,
                        'user_modified' => $record->email,
                        'message' => 'Saque de R$ ' . $record->amount . ' recusado',
                        'type' => 'admin',
                    ]);

                    Notification::make()
                        ->title('Pagamento recusado')
                        ->body("O pagamento de R$ {$record->amount} para {$record->email} foi recusado.")
                        ->success()
                        ->send();
                } else {
                    Notification::make()
                        ->title('Erro ao recusar o pagamento')
                        ->body("Não foi encontrado um usuário com o e-mail {$record->email}.")
                        ->danger()
                        ->send();
                }
            })
            ->visible(fn($record) => $record->status == 16);
    }
}
