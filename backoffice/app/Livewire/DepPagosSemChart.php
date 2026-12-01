<?php

namespace App\Livewire;

use App\Models\PaymentHistory;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class DepPagosSemChart extends ChartWidget
{
    protected static ?string $heading = 'Média de depósitos pagos';

    protected function getData(): array
    {
        $startDate = Carbon::now()->subDays(7)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        $dailyAverages = [];

        for ($day = 0; $day < 7; $day++) {
            $dailyAverages[$day] = 0;
        }

        $deposits = PaymentHistory::selectRaw('DAYOFWEEK(created_at) as day_of_week, COUNT(*) as total')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('day_of_week')
            ->get();

        $paidDeposits = PaymentHistory::selectRaw('DAYOFWEEK(created_at) as day_of_week, COUNT(*) as total')
            ->where('offer_state', 'paid')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('day_of_week')
            ->get();

        foreach ($deposits as $deposit) {
            $dayOfWeek = $deposit->day_of_week - 1;
            $dailyAverages[$dayOfWeek] = $deposit->total;
        }

        foreach ($paidDeposits as $paidDeposit) {
            $dayOfWeek = $paidDeposit->day_of_week - 1;
            $totalDeposits = $dailyAverages[$dayOfWeek];
            $dailyAverages[$dayOfWeek] = $totalDeposits > 0 ? $paidDeposit->total / $totalDeposits : 0;
        }

        $dayLabels = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $formattedDailyAverages = array_combine($dayLabels, $dailyAverages);

        return [
            'datasets' => [
                [
                    'label' => 'Média de depósitos pagos',
                    'data' => array_values($formattedDailyAverages),
                    'borderColor' => 'rgba(75, 192, 192, 1)',
                    'backgroundColor' => 'rgba(75, 192, 192, 0.2)',
                ],
            ],
            'labels' => array_keys($formattedDailyAverages),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
