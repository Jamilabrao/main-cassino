<?php

namespace App\Livewire;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\GgrPayHistory;
use App\Models\GamesHistory;
use App\Models\Config;
use Filament\Support\Enums\IconPosition;

class GgrStat extends BaseWidget
{
    protected function getStats(): array
    {
        $config = Config::first();
        $ggrPercent = $config->ggr_percent;
        $walletGgr = '$ ' . number_format($config->wallet_ggr, 2, ',', '.');
        $ggr = $this->getGgr();

        return [

            Stat::make('Taxa GGR', $ggrPercent . '%')
                ->icon('heroicon-o-receipt-percent', IconPosition::Before)
                ->chart([0, 0])
                ->color('success'),

            Stat::make('Perdas nos provedores', $ggr['perdaProv'])
                ->icon('uni-money-insert-o', IconPosition::Before)
                ->chart([0, 0])
                ->color('danger'),

            Stat::make('GGR pago', $walletGgr)
                ->icon('uni-money-withdraw-o', IconPosition::Before)
                ->chart([0, 0])
                ->color('success'),

            Stat::make('Dívida atual', $ggr['debAtual'])
                ->icon('uni-money-withdrawal-o', IconPosition::Before)
                ->chart([0, 0])
                ->color('gray'),

        ];
    }

    protected function getGgr()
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

        $net_loss = floatval($gamesHistory->net_loss);


        return [
            'debAtual' => '$ ' . number_format($total, 2, ',', '.'),
            'perdaProv' => '$ ' . number_format($net_loss, 2, ',', '.')
        ];
    }
}
