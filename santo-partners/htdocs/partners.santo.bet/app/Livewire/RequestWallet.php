<?php

namespace App\Livewire;

use App\Models\Config;
use Livewire\Component;
use Filament\Actions\Action;
use App\Models\WithdrawAffiliate;
use Filament\Notifications\Notification;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Contracts\HasForms;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\MaxWidth;

use function PHPUnit\Framework\throwException;

class RequestWallet extends Component implements HasForms, HasActions
{
    use InteractsWithActions, InteractsWithForms;

    public function mount()
    {
        // Inicializa a variável para evitar erros
    }

    public function requestAction(): Action
    {
        return Action::make('request')
            ->label('Solicitar saque')
            ->form([
                TextInput::make('amount')
                    ->helperText('Saldo disponivel: R$ ' . number_format(auth()->user()->referRewards, 2, ',', '.'))
                    ->label('Valor:')
                    ->prefix('R$')
                    ->numeric()
                    ->required(),
            ])
            ->modalIcon('uni-money-insert-o')
            ->modalAlignment(Alignment::Center)
            ->modalWidth(MaxWidth::Large)
            ->modalSubmitActionLabel('Solicitar saque')
            ->extraAttributes(['class' => "button-withdraw-wallet"])

            ->action(function (array $data) {
                $config  = Config::first();
                $user    = auth()->user();
                $amount  = $data['amount'];

                try {
                    if (!isset($user->cpf)) {
                        throw new \Exception('Você ainda não cadastrou seu CPF. Cadastre-o na nas configurações da sua conta.');
                    }

                    if ($user->referRewards < $amount) {
                        throw new \Exception('Saldo insuficiente para realizar o saque.');
                    }

                    if ($amount < $config->w_min_affiliate) {
                        throw new \Exception('O valor mínimo para realizar o saque é de R$' . $config->w_min_affiliate);
                    }

                    if ($amount > $config->w_max_affiliate) {
                        throw new \Exception('O valor mínimo para realizar o saque é de R$' . $config->w_max_affiliate);
                    }

                    $last24hr = WithdrawAffiliate::where('email', $user->email)
                        ->where('created_at', '>=', now()->subDay())
                        ->count();

                    if ($last24hr >= $config->dl_affiliate) {
                        throw new \Exception('Você já atingiu o limite de saques diários.');
                    }

                    $sendWithdraw = WithdrawAffiliate::create([
                        'email' => $user->email,
                        'amount' => $amount,
                        'pix' => $user->cpf,
                        'status' => 16
                    ]);

                    if ($sendWithdraw) {
                        $user->decrement('referRewards', $amount);

                        Notification::make()
                            ->title('Saque solicitado com sucesso')
                            ->success()
                            ->send();
                    } else {
                        throw new \Exception('Tente novamente após uns minutos');
                    }
                } catch (\Exception $e) {
                    Notification::make()
                        ->title('Ocorrreu um erro ao solicitar o saque')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public function callAction(string $name)
    {
        $action = collect($this->getActions())->firstWhere('name', $name);
        if ($action) {
            $action->call($this);
        }
    }

    public function render()
    {
        return view('livewire.request-wallet');
    }
}
