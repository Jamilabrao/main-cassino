<?php

// admin

namespace App\Filament\Pages;

use App\Livewire\GgrProvider;
use App\Livewire\GgrStat;
use App\Livewire\GgrTable;
use App\Models\AuditLog;
use App\Models\Config;
use App\Models\GamesHistory;
use App\Models\GgrPayHistory;
use App\Services\TwoFactorGuard;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Ggr extends Page
{
    protected static function getResourcePolicy()
    {
        return \App\Policies\GgrPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    protected static ?string $navigationIcon = 'uni-percentage-o';

    protected static string $view = 'filament.pages.ggr';

    protected static ?string $navigationLabel = 'Fatura GGR';

    protected static ?string $title = 'GGR';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationGroup = 'Financeiro';

    public ?float $ggrDebtPreview = null;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('inform_payment')
                ->label('Informar pagamento')
                ->icon('uni-money-insert-o')
                ->color('success')
                ->modalIcon('uni-money-insert-o')
                ->modalHeading('Informar pagamento de GGR')
                ->modalDescription('O valor informado entra no GGR pago e é abatido da dívida atual.')
                ->modalSubmitActionLabel('Abater saldo')
                ->modalAlignment(Alignment::Center)
                ->modalWidth(MaxWidth::Large)
                ->mountUsing(function ($form) {
                    $this->ggrDebtPreview = $this->currentDebt();
                    $form?->fill();
                })
                ->form([
                    Forms\Components\Placeholder::make('current_debt')
                        ->label('Dívida atual')
                        ->content(fn () => $this->money((float) $this->ggrDebtPreview)),
                    Forms\Components\TextInput::make('paid_at')
                        ->label('Data do pagamento')
                        ->type('datetime-local')
                        ->required()
                        ->default(now()->format('Y-m-d\TH:i'))
                        ->extraInputAttributes([
                            'max' => now()->endOfDay()->format('Y-m-d\TH:i'),
                        ])
                        ->rule('date')
                        ->rule('before_or_equal:' . now()->endOfDay()->toDateTimeString()),
                    Forms\Components\TextInput::make('amount')
                        ->label('Valor pago')
                        ->prefix('$')
                        ->required()
                        ->numeric()
                        ->minValue(0.01)
                        ->step(0.01)
                        ->live(),
                    Forms\Components\Placeholder::make('debt_after')
                        ->label('Dívida após o abatimento')
                        ->content(function ($get) {
                            $amount = floatval($get('amount'));

                            if ($amount <= 0) {
                                return '—';
                            }

                            return $this->money((float) $this->ggrDebtPreview + $amount);
                        }),
                    TwoFactorGuard::field(),
                ])
                ->action(function (array $data): void {
                    if (!auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev'])) {
                        Notification::make()
                            ->title('Você não tem permissão para informar este pagamento.')
                            ->danger()
                            ->send();

                        return;
                    }

                    if (env('APP_DEMO')) {
                        Notification::make()
                            ->title('Esta alteração não pode ser feita na versão de demonstração.')
                            ->danger()
                            ->send();

                        return;
                    }

                    if (!TwoFactorGuard::authorize($data['two_factor_code'] ?? null)) {
                        throw ValidationException::withMessages([
                            'two_factor_code' => 'Código 2FA inválido.',
                        ]);
                    }

                    $amount = round((float) $data['amount'], 2);
                    $paidAt = \Carbon\Carbon::parse($data['paid_at'])->format('Y-m-d H:i:s');

                    DB::transaction(function () use ($amount, $paidAt) {
                        $config = Config::query()->lockForUpdate()->first();

                        if (!$config) {
                            throw new \RuntimeException('Configuração não encontrada.');
                        }

                        $paidBefore = round((float) $config->wallet_ggr, 2);
                        $config->wallet_ggr = round($paidBefore + $amount, 2);
                        $config->save();

                        GgrPayHistory::create([
                            'offer_id' => 'manual-' . Str::lower(Str::random(12)),
                            'offer_state' => 'paid',
                            'saldo_ggr' => $paidBefore,
                            'amount' => $amount,
                            'final_balance' => round((float) $config->wallet_ggr, 2),
                            'created_at' => $paidAt,
                            'updated_at' => $paidAt,
                        ]);

                        AuditLog::create([
                            'user_id' => auth()->id(),
                            'user_email' => auth()->user()->email,
                            'user_modified' => 'Fatura GGR',
                            'message' => 'Informou pagamento de GGR de $ ' . number_format($amount, 2, ',', '.') . ' em ' . \Carbon\Carbon::parse($paidAt)->format('d/m/Y H:i'),
                            'type' => 'admin',
                        ]);
                    });

                    Notification::make()
                        ->title('Pagamento informado')
                        ->body('O valor foi abatido da dívida de GGR.')
                        ->success()
                        ->send();

                    $this->redirect(static::getUrl());
                }),
        ];
    }

    protected function currentDebt(): float
    {
        $config = Config::first();

        if (!$config) {
            return 0;
        }

        $gamesHistory = GamesHistory::where('demo', 0)
            ->selectRaw('
                (SUM(CASE WHEN `action` = "win" THEN amount ELSE 0 END) - SUM(CASE WHEN `action` = "bet" THEN amount ELSE 0 END)) AS net_loss
            ')
            ->first();

        $netLoss = floatval($gamesHistory->net_loss ?? 0);
        $ggr = $netLoss * (floatval($config->ggr_percent) / 100);

        return $ggr + floatval($config->wallet_ggr);
    }

    protected function money(float $value): string
    {
        return '$ ' . number_format($value, 2, ',', '.');
    }

    protected function getHeaderWidgets(): array
    {
        return [
            GgrStat::class,
            GgrTable::class,
            GgrProvider::class

        ];
    }
}
