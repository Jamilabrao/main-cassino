<?php

namespace App\Livewire;

use App\Models\GamesHistory;
use Carbon\Carbon;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MetricsStatsThree extends BaseWidget
{

    protected function getStats(): array
    {

        $gamesHistory = $this->getGamesHistory();

        return [
            Stat::make('Entradas do dia', $gamesHistory['bet_display'])
                ->icon('uni-book-alt-o', IconPosition::After)
                ->chart([0, 0])
                ->color('info'),
            Stat::make('Ganhos de apostas do dia', $gamesHistory['win_display'])
                ->icon('uni-money-withdraw-o', IconPosition::After)
                ->chart([0, 0])
                ->color('info'),
            Stat::make('Lucro do dia', $gamesHistory['profit_display'])
                ->icon('uni-money-bill-stack-o', IconPosition::After)
                ->chart([0, 0])
                ->color('info'),

        ];
    }


    protected function getGamesHistory()
    {

        // Obter a data do primeiro e do último depósito
        $firstDeposit = GamesHistory::orderBy('created_at', 'asc')->first();
        $lastDeposit = GamesHistory::orderBy('created_at', 'desc')->first();

        if (!$firstDeposit || !$lastDeposit) {
            return [

                'bet_display' => 0,
                'win_display' => 0,
                'profit_display' => 0

            ];
        }

        // Calcular o número total de dias no intervalo
        $startDate = Carbon::parse($firstDeposit->created_at)->startOfDay();
        $endDate = Carbon::parse($lastDeposit->created_at)->startOfDay();
        $totalDays = $startDate->diffInDays($endDate) + 1; // Adicionar 1 para incluir o primeiro dia

        //Calcular total bets por dia
        $betHistory = GamesHistory::where('action', 'bet')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->get()
            ->pluck('count', 'date');

        // Calcular o total de depósitos pagos
        $totalBets = $betHistory->sum();

        // Calcular a média de depósitos pagos por dia considerando todos os dias no intervalo
        $averageBetPerDay = $totalBets > 0 ? $totalBets / $totalDays : 0;

        $bet_display = '$ ' . number_format($averageBetPerDay, 2, ',', '.');

        //Calcular Ganhos em Apostas
        $winHistory = GamesHistory::where('action', 'win')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->get()
            ->pluck('count', 'date');

        // Calcular o total de depósitos pagos
        $totalWins = $winHistory->sum();

        // Calcular a média de depósitos pagos por dia considerando todos os dias no intervalo
        $averageWinPerDay = $totalWins > 0 ? $totalWins / $totalDays : 0;

        $averageWin = $averageBetPerDay - $averageWinPerDay;

        $win_display = '$ ' . number_format($averageWin, 2, ',', '.');

        //Calcular Ganhos em Apostas
        $lossHistory = GamesHistory::where('action', 'loss')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->get()
            ->pluck('count', 'date');

        // Calcular o total de depósitos pagos
        $totalLoss = $lossHistory->sum();

        // Calcular a média de depósitos pagos por dia considerando todos os dias no intervalo
        $averageLossPerDay = $totalLoss > 0 ? $totalLoss / $totalDays : 0;

        $profitToday =  $averageBetPerDay +  $averageLossPerDay - $averageWinPerDay;

        $profit_display = '$ ' . number_format($profitToday, 2, ',', '.');

        return [

            'bet_display' => $bet_display,
            'win_display' => $win_display,
            'profit_display' => $profit_display

        ];
    }
}
