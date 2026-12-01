<?php

namespace App\Livewire;

use App\Models\PaymentHistory;
use App\Models\User;
use Carbon\Carbon;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MetricsStatsTwo extends BaseWidget
{


    protected function getStats(): array
    {

        $depositsPerDay = $this->getDepositsPerDay();
        $paidDepositsPerDay = $this->getPaidDepositsPerDay();
        $registerToday = $this->getRegister();


        return [

            Stat::make('Média diária de PIX gerados', $depositsPerDay['averageDepositsPerDay'])
                ->icon('uni-money-bill-o', IconPosition::After)
                ->chart([0, 0])
                ->color('success'),
            Stat::make('Média diária de PIX pagos', $paidDepositsPerDay['averagePaidDepositsPerDay'])
                ->icon('uni-money-withdraw-o', IconPosition::After)
                ->chart([0, 0])
                ->color('danger'),
            Stat::make('Média diária de cadastros', $registerToday['registerToday'])
                ->icon('heroicon-o-user-group', IconPosition::After)
                ->chart([0, 0])
                ->color('info'),

        ];
    }

    public function getDepositsPerDay()
    {
        // Obter a data do primeiro e do último depósito
        $firstDeposit = PaymentHistory::orderBy('created_at', 'asc')->first();
        $lastDeposit = PaymentHistory::orderBy('created_at', 'desc')->first();

        if (!$firstDeposit || !$lastDeposit) {
            return [
                'averageDepositsPerDay' => 0,
            ];
        }

        // Calcular o número total de dias no intervalo
        $startDate = Carbon::parse($firstDeposit->created_at)->startOfDay();
        $endDate = Carbon::parse($lastDeposit->created_at)->startOfDay();
        $totalDays = $startDate->diffInDays($endDate) + 1; // Adicionar 1 para incluir o primeiro dia

        // Obter os depósitos agrupados por dia
        $depositsByDate = PaymentHistory::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->get()
            ->pluck('count', 'date');

        // Calcular o total de depósitos
        $totalDeposits = $depositsByDate->sum();

        // Calcular a média de depósitos por dia considerando todos os dias no intervalo
        $averageDepositsPerDay = $totalDeposits / $totalDays;
        $averageDepositsPerDay = number_format($averageDepositsPerDay, 2);

        return [

            'averageDepositsPerDay' => $averageDepositsPerDay

        ];
    }

    public function getPaidDepositsPerDay()
    {
        // Obter a data do primeiro e do último depósito pago
        $firstDeposit = PaymentHistory::orderBy('created_at')->first();
        $lastDeposit = PaymentHistory::orderBy('created_at', 'desc')->first();

        if (!$firstDeposit || !$lastDeposit) {
            return [
                'averagePaidDepositsPerDay' => 0,
            ];
        }

        // Calcular o número total de dias no intervalo
        $startDate = Carbon::parse($firstDeposit->created_at)->startOfDay();
        $endDate = Carbon::parse($lastDeposit->created_at)->startOfDay();
        $totalDays = $startDate->diffInDays($endDate) + 1; // Adicionar 1 para incluir o primeiro dia

        // Obter os depósitos pagos agrupados por dia
        $depositsByDate = PaymentHistory::where('offer_state', 'paid')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->get()
            ->pluck('count', 'date');

        // Calcular o total de depósitos pagos
        $totalDeposits = $depositsByDate->sum();

        // Calcular a média de depósitos pagos por dia considerando todos os dias no intervalo
        $averageDepositsPerDay = $totalDeposits / $totalDays;

        $averagePaidDepositsPerDay = number_format($averageDepositsPerDay, 2);

        return [

            'averagePaidDepositsPerDay' => $averagePaidDepositsPerDay

        ];
    }

    protected function getRegister()
    {
        $firstUser = User::orderBy('created_at', 'asc')->first();

        if (!$firstUser) {
            return [
                'registerToday' => 0,
            ];
        }

        $startDate = $firstUser->created_at;
        $endDate = Carbon::now()->endOfDay();

        $totalRegistrations = User::whereBetween('created_at', [$startDate, $endDate])->count();
        $totalDays = $startDate->diffInDays($endDate) + 1;
        $averageDaily = $totalDays > 0 ? $totalRegistrations / $totalDays : 0;
        $averageDaily = number_format($averageDaily, 2);

        return [
            'registerToday' => $averageDaily,
        ];
    }
}
