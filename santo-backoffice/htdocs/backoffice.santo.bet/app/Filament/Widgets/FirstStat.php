<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Models\Config;
use App\Models\GamesHistory;
use App\Models\GgrPayHistory;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Akaunting\Money\Money;
use Carbon\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class FirstStat extends BaseWidget
{

    use InteractsWithPageFilters;

    protected function getStats(): array
    {

        $config = Config::first();;

        $totalSales = User::sum('wallet');
        $UserBalance = User::where('wallet', ">", 0.0)->count();
        $formattedTotalSales = '$ ' . number_format($totalSales, 2, ',', '.');

        $ggrWallet = $this->getGgrWallet();
        $ggrPayment = $this->getGGRPaymentHistory();

        return [
            Stat::make('Usuários na casa', User::count())
                ->description('Usuários cadastrados')
                ->descriptionIcon('heroicon-m-user-group', IconPosition::Before)
                ->chart([0, 0])
                ->color('gray'),
            Stat::make('Saldo dos jogadores', $formattedTotalSales)
                ->description("{$UserBalance} jogadores com saldo")
                ->descriptionIcon('uni-wallet-o', IconPosition::Before)
                ->chart([0, 0])
                ->color('gray'),
            Stat::make('Saldo GGR', $ggrWallet['debAtual'])
                ->description("Taxa ( {$config->ggr_percent}% )")
                ->descriptionIcon('heroicon-o-receipt-percent', IconPosition::Before)
                ->chart([0, 0])
                ->color('gray'),
            Stat::make('GGR pago', $ggrPayment['ggrPaymentSum'])
                ->icon('heroicon-c-funnel', IconPosition::After)
                ->description("{$ggrPayment['ggrPaymentCount']} pagamentos feitos")
                ->descriptionIcon('uni-money-bill-o', IconPosition::Before)
                ->chart([0, 0])
                ->color('gray'),
        ];
    }

    protected function getGGRPaymentHistory()
    {

        $startDate = $this->filters['Start Date'] ?? null;
        $endDate = $this->filters['End Date'] ?? null;

        if ($startDate !== null && $endDate !== null) {
            // Adiciona o horário de início e fim do dia para as datas
            $startDate = $startDate . ' 00:00:00';
            $endDate = $endDate . ' 23:59:59';

            $ggrPaymentCount = GgrPayHistory::whereBetween('created_at', [$startDate, $endDate])
                ->where('offer_state', 'paid')->count();

            $ggrPaymentSum = GgrPayHistory::whereBetween('created_at', [$startDate, $endDate])
                ->where('offer_state', 'paid')->sum('amount');
        } else {
            $ggrPaymentCount = GgrPayHistory::where('offer_state', 'paid')->count();
            $ggrPaymentSum = GgrPayHistory::where('offer_state', 'paid')->sum('amount');
        }

        $formatedGgrPaymentSum = '$ ' . number_format($ggrPaymentSum, 2, ',', '.');

        return [

            'ggrPaymentCount' => $ggrPaymentCount,
            'ggrPaymentSum' => $formatedGgrPaymentSum
        ];
    }

    protected function getGgrWallet()
    {

        $gamesHistory = GamesHistory::where('demo', 0)
            ->selectRaw('
                SUM(CASE WHEN `action` = "bet" THEN amount ELSE 0 END) AS total_bet_amount,
                SUM(CASE WHEN `action` = "win" THEN amount ELSE 0 END) AS total_win_amount,
                (SUM(CASE WHEN `action` = "win" THEN amount ELSE 0 END) - SUM(CASE WHEN `action` = "bet" THEN amount ELSE 0 END)) AS net_loss
            ')
            ->first();

        $config = Config::first();

        if (!$gamesHistory || !$config) {
            return false;
        }

        // Calcular GGR
        $tx_ggr = $config->ggr_percent / 100;
        $ggr = floatval($gamesHistory->net_loss) * $tx_ggr;

        $total = $ggr + floatval($config->wallet_ggr);



        return [
            'debAtual' => '$ ' . number_format($total, 2, ',', '.'),
        ];
    }
}
