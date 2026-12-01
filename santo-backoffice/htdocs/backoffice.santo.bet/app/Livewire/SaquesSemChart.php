<?php

namespace App\Livewire;

use App\Models\Withdraw;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class SaquesSemChart extends ChartWidget
{
    protected static ?string $heading = 'Média de saques';

    protected function getData(): array
    {
        $startDate = Carbon::now()->subDays(7)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        // Obtém saques aprovados agrupados por dia da semana nos últimos 7 dias
        $withdrawsPerDayOfWeek = Withdraw::selectRaw('DAYOFWEEK(date) as day_of_week, SUM(amount) as total_amount, COUNT(*) as count')
            ->where('status', '1')
            ->whereBetween('date', [$startDate, $endDate])
            ->groupBy('day_of_week')
            ->get();

        $dailyAverages = [];

        for ($day = 1; $day <= 7; $day++) {
            $dayWithdraws = $withdrawsPerDayOfWeek->firstWhere('day_of_week', $day);
            $dailyAverages[$day] = $dayWithdraws ? number_format($dayWithdraws->total_amount / $dayWithdraws->count,) : 0;
        }

        $dayLabels = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $formattedDailyAverages = array_combine($dayLabels, $dailyAverages);

        return [
            'datasets' => [
                [
                    'label' => 'Média diária de saques (R$)',
                    'data' => array_values($formattedDailyAverages),
                    'borderColor' => 'rgba(255, 99, 132, 1)',
                    'backgroundColor' => 'rgba(255, 99, 132, 0.2)',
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
