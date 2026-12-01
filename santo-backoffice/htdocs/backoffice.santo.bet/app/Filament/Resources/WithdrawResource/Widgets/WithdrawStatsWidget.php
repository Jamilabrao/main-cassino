<?php

namespace App\Filament\Resources\WithdrawResource\Widgets;

use App\Models\Withdraw;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WithdrawStatsWidget extends BaseWidget
{
    protected static ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $withdrawalThisWeek = Withdraw::where('status', '1')
            ->whereBetween('date', [today()->startOfWeek(), today()->endOfWeek()])
            ->get();
        $countThisWeek = $withdrawalThisWeek->count();
        $avgThisWeek = $withdrawalThisWeek->avg('amount');
        $totalThisWeek = $withdrawalThisWeek->sum('amount');

        return [
            Stat::make('Saques aprovados', $countThisWeek)
                ->description('Nesta semana'),

            Stat::make('Média dos pagamentos', '$ ' . number_format($avgThisWeek, 2, ',', '.'))
                ->description('Nesta semana'),

            Stat::make('Total pago', '$ ' . number_format($totalThisWeek, 2, ',', '.'))
                ->description('Nesta semana')
        ];
    }
}
