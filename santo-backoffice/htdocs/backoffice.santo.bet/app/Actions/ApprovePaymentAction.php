<?php

namespace App\Actions;

use App\Models\Config;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use App\Models\User;
use App\Models\Gateway;
use App\Traits\GatewayApi;
use Filament\Forms;
use Filament\Support\Enums\Alignment;
use Illuminate\Support\Facades\Hash;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;

class ApprovePaymentAction
{
    use GatewayApi;

    public static function make(): Action
    {
        return Action::make('approve_payment')
            ->button()
            ->hiddenLabel()
            ->tooltip('Aprovar pagamento')
            ->icon('heroicon-m-check')
            ->color('success')
            ->modalIcon('heroicon-m-check')
            ->modalHeading(fn($record) => new HtmlString("
                Aprovar o saque de {$record->email}<br>
                Valor: R$ " . number_format($record->amount, 2, ',', '.') . "
            "))
            ->modalSubmitActionLabel('Aprovar pagamento')
            ->modalAlignment(Alignment::Center)
            ->modalWidth(MaxWidth::Large)
            ->form([
                Forms\Components\TextInput::make('gatewaypass')
                    ->label('Digite sua senha financeira:')
                    ->password()
                    ->required(),
                \App\Services\TwoFactorGuard::field(),
            ])
            ->action(function ($record, $data): void {
                if (!\App\Services\TwoFactorGuard::authorize($data['two_factor_code'] ?? null)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'two_factor_code' => 'Código 2FA inválido.',
                    ]);
                }

                if ($record->status == 1) {
                    Notification::make()
                        ->title('Erro ao aprovar o pagamento')
                        ->body("Pagamento já aprovado")
                        ->danger()
                        ->send();

                    return;
                }

                $walletUser = User::where('email', $record->email)->first();

                if ($walletUser) {

                    $gatwPass = Gateway::where('gateway_name', 'GatewayPass')->first();

                    if (!$gatwPass || !Hash::check($data['gatewaypass'], $gatwPass->gateway_secret)) {
                        Notification::make()
                            ->title('Erro ao aprovar o pagamento')
                            ->body("Senha financeira incorreta")
                            ->danger()
                            ->send();

                        return;
                    }

                    $approvePaymentAction = new self();
                    $approvePaymentAction->getGatewayActive($record);

                    try {
                        $config = Config::first();
                        Http::post(rtrim($config->websiteurl, '/') . '/api/send-withdraw-email', [
                            'email' => $record->email,
                            'amount' => $record->amount,
                        ]);
                    } catch (\Exception $e) {
                    }
                } else {
                    Notification::make()
                        ->title('Erro ao aprovar o pagamento')
                        ->body("Não foi encontrado um usuário com o e-mail {$record->email}.")
                        ->danger()
                        ->send();
                }
            })
            ->visible(fn($record) => $record->status == 16);
    }
}
