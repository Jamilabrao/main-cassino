<?php

namespace App\Filament\Resources\PaymentHistoryResource\Widgets;

use App\Models\PaymentHistory;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class DepositStatsWidget extends BaseWidget
{
    protected static ?string $pollingInterval = null;

    protected function getStats(): array
    {
        return [
            $this->getThisWeekDepositsCount(),
            $this->getAvgWorthDepositsThisWeek(),
            $this->getTotalWorthThisWeek(),
        ];
    }

    protected function getThisWeekDepositsCount(): Stat
    {
        $depositsThisWeek = DB::table('payment_history')
            ->whereBetween('created_at', [today()->startOfWeek(), today()->endOfWeek()])
            ->where('offer_state', 'paid')
            ->count();
        $depositsLastWeek = DB::table('payment_history')
            ->whereBetween('created_at', [today()->startOfWeek()->subWeek(), today()->endOfWeek()->subWeek()])
            ->where('offer_state', 'paid')
            ->count();

        return Stat::make('Depósitos nesta semana', $depositsThisWeek)
            ->description('Semana passada: ' . $depositsLastWeek)
            ->descriptionColor('gray')
            ->chart([$depositsLastWeek, $depositsThisWeek])
            ->color($depositsThisWeek >= $depositsLastWeek ? 'success' : 'gray');
    }

    protected function getAvgWorthDepositsThisWeek(): Stat
    {
        $avgDeposits = PaymentHistory::whereBetween('created_at', [today()->startOfWeek(), today()->endOfWeek()])
            ->where('offer_state', 'paid')
            ->avg('worth');
        $avgDepositsLastWeek = PaymentHistory::whereBetween('created_at', [today()->startOfWeek()->subWeek(), today()->endOfWeek()->subWeek()])
            ->where('offer_state', 'paid')
            ->avg('worth');


        return Stat::make('Média de depósitos', '$ ' . number_format($avgDeposits, 2, ',', '.'))
            ->description('Semana passada: $ ' . number_format($avgDepositsLastWeek, 2, ',', '.'))
            ->descriptionColor('gray')
            ->chart([$avgDepositsLastWeek * 100, $avgDeposits * 100])
            ->color($avgDeposits >= $avgDepositsLastWeek ? 'success' : 'gray');
    }

    protected function getTotalWorthThisWeek()
    {
        $totalWorth = PaymentHistory::whereBetween('created_at', [today()->startOfWeek(), today()->endOfWeek()])
            ->where('offer_state', 'paid')
            ->sum('worth');
        $totalWorthLastWeek = PaymentHistory::whereBetween('created_at', [today()->startOfWeek()->subWeek(), today()->endOfWeek()->subWeek()])
            ->where('offer_state', 'paid')
            ->sum('worth');

        return Stat::make('Total depositado nesta semana', '$ ' . number_format($totalWorth, 2, ',', '.'))
            ->description('Semana passada: $ ' . number_format($totalWorthLastWeek, 2, ',', '.'))
            ->descriptionColor('gray')
            ->chart([$totalWorthLastWeek, $totalWorth])
            ->color($totalWorth >= $totalWorthLastWeek ? 'success' : 'gray');
    }
}
