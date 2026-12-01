<?php

namespace App\Livewire;

use App\Models\GamesHistory;
use Carbon\Carbon;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class BetChart extends ChartWidget
{
    protected static ?string $heading = 'Apostas';

    protected static string $color = 'primary';

    protected function getData(): array
    {
        $startDate = Carbon::now()->subDays(60)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        $betsPerDay = GamesHistory::selectRaw('DATE(created_at) as date, SUM(amount) as total')
            ->where('action', 'bet')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        $labels = $betsPerDay->pluck('date')->map(function ($date) {
            return Carbon::parse($date)->format('d/m/Y');
        })->toArray();

        $bets = $betsPerDay->pluck('total')->toArray();

        $winPerDay = GamesHistory::selectRaw('DATE(created_at) as date, SUM(amount) as total')
            ->where('action', 'win')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        $labels = $winPerDay->pluck('date')->map(function ($date) {
            return Carbon::parse($date)->format('d/m/Y');
        })->toArray();

        $wins = $winPerDay->pluck('total')->toArray();

        // LOSS

        $lossPerDay = GamesHistory::selectRaw('DATE(created_at) as date, SUM(amount) as total')
            ->where('action', 'loss')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        $labels = $lossPerDay->pluck('date')->map(function ($date) {
            return Carbon::parse($date)->format('d/m/Y');
        })->toArray();

        $loss = $lossPerDay->pluck('total')->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Apostas',
                    'data' => $bets,
                    'borderColor' => 'rgba(75, 192, 192, 1)',
                    'backgroundColor' => 'rgba(75, 192, 192, 0.2)',
                ],
                [
                    'label' => 'Ganhos',
                    'data' => $wins,
                    'borderColor' => 'rgba(54, 244, 70, 1)',
                    'backgroundColor' => 'rgba(54, 244, 70, 0.2)',
                ],
                [
                    'label' => 'Perdas',
                    'data' => $loss,
                    'borderColor' => 'rgba(210, 11, 11, 1)',
                    'backgroundColor' => 'rgba(210, 11, 11, 0.2)',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<JS
            {
                scales: {
                    y: {
                        ticks: {
                            callback: function(value) {
                                return '$ ' + value.toFixed(2).replace('.', ',');
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += '$ ' + context.parsed.y.toFixed(2).replace('.', ',');
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        JS);
    }
}
