<?php

namespace App\Filament\Resources\UserResource\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class UserInfosWidget extends BaseWidget
{
    public ?Model $record = null;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $totalBalance = $this->record->wallet + $this->record->wallet_bonus;
        $depositos = $this->getDeposits();
        $saques = $this->getWithdrawal();
        $totalLucro = $depositos['totalSum'] - $saques['totalSum'];
        $totalConvidados = $this->getCountInvitedUsers();
        $createdAt = $this->record->created_at;
        $now = Carbon::now();
        $daysPassed = $createdAt->diffInDays($now);

        $userInfos = $this->getInfos();

        $stats = [
            Stat::make('Saldo total', '$ ' . number_format($totalBalance, 2, ',', '.'))
                ->icon('heroicon-o-currency-dollar')
                ->description('Saldo real + bônus')
                ->extraAttributes(['class' => 'user-stats']),

            Stat::make('Saldo real', '$ ' . number_format($this->record->wallet, 2, ',', '.'))
                ->icon('uni-wallet-o')
                ->description('Saldo de comissão $ ' . number_format($this->record->referRewards, 2, ',', '.'))
                ->extraAttributes(['class' => 'user-stats']),

            Stat::make('Saldo de bônus', '$ ' . number_format($this->record->wallet_bonus, 2, ',', '.'))
                ->icon('uni-wallet-o')
                ->description('Válido apenas para PG Soft')
                ->extraAttributes(['class' => 'user-stats']),

            Stat::make('Data de entrada', $this->record->created_at->format('d/m/Y H:i'))
                ->icon('heroicon-o-calendar-days')
                ->description('Cadastrado há ' . round($daysPassed) . ' dia' . ($daysPassed == 1 ? '' : 's'))
                ->extraAttributes(['class' => 'user-stats user-created-at-stats']),

            Stat::make('Total depositado', '$ ' . number_format($depositos['totalSum'], 2, ',', '.'))
                ->icon('heroicon-o-currency-dollar')
                ->description($depositos['count'] . ' depósito' . ($depositos['count'] == 1 ? '' : 's'))
                ->extraAttributes(['class' => 'user-stats']),

            Stat::make('Total sacado', '$ ' . number_format($saques['totalSum'], 2, ',', '.'))
                ->icon('heroicon-o-currency-dollar')
                ->description($saques['count'] . ' saque' . ($saques['count'] == 1 ? '' : 's'))
                ->extraAttributes(['class' => 'user-stats']),

            Stat::make('Lucro', '$ ' . number_format($totalLucro, 2, ',', '.'))
                ->icon('heroicon-o-currency-dollar')
                ->description('Depósitos - saques')
                ->extraAttributes(['class' => 'user-stats']),

            Stat::make('Convidados', $totalConvidados)
                ->icon('heroicon-o-users')
                ->description('Total de convidados')
                ->extraAttributes(['class' => 'user-stats']),
        ];


        if ($this->record->affiliate) {
            $affiliateStats = [
                Stat::make('Ganhos de CPA', '$ ' . number_format($userInfos['ganhoCpa'], 2, ',', '.'))
                    ->icon('heroicon-o-currency-dollar')
                    ->description('Total ganho em CPA')
                    ->extraAttributes(['class' => 'user-stats']),

                Stat::make('Ganho REV', '$ ' . number_format($userInfos['ganhoRev'], 2, ',', '.'))
                    ->icon('heroicon-o-currency-dollar')
                    ->description('Total ganho em REV')
                    ->extraAttributes(['class' => 'user-stats']),

                Stat::make('Depositantes', $userInfos['depositantes'])
                    ->icon('heroicon-o-users')
                    ->description('Total de depositantes')
                    ->extraAttributes(['class' => 'user-stats']),

                Stat::make('Depósito trazido', '$ ' . number_format($userInfos['depositoTrago'], 2, ',', '.'))
                    ->icon('heroicon-o-currency-dollar')
                    ->description('Total de depósito trazido')
                    ->extraAttributes(['class' => 'user-stats']),
            ];

            $stats = array_merge($stats, $affiliateStats);
        }

        return $stats;
    }

    private function getDeposits()
    {
        $results = DB::table('payment_history')
            ->where('user', $this->record->email)
            ->where('offer_state', 'paid')
            ->get();

        return [
            'totalSum' => $results?->sum('worth') ?? 0,
            'count' => $results?->count(),
        ];
    }

    private function getWithdrawal()
    {
        $results = DB::table('withdraw')
            ->where('email', $this->record->email)
            ->where('status', 1)
            ->get();

        return [
            'totalSum' => $results?->sum('amount') ?? 0,
            'count' => $results?->count(),
        ];
    }

    private function getCountInvitedUsers()
    {
        return DB::table('users')
            ->where('inviter', $this->record->email)
            ->count() ?? 0;
    }

    private function getInfos()
    {

        $user = $this->record;

        return [

            'ganhoCpa' => $user->cpa_sum,
            'ganhoRev' => $user->rev_sum,
            'depositantes' => $user->invited_deposit,
            'depositoTrago' => $user->invited_deposit_sum

        ];
    }
}
