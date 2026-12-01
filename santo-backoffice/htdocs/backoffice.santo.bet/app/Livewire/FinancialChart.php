<?php

namespace App\Livewire;

use App\Models\GamesHistory;
use App\Models\PaymentHistory;
use App\Models\Withdraw;
use App\Models\WithdrawAffiliate;
use Carbon\Carbon;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class FinancialChart extends ChartWidget
{
    protected static ?string $heading = 'Financeiro';

    protected static string $color = 'success';

    protected function getData(): array
    {

        $startDate = Carbon::now()->subDays(15)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        $dateRange = collect();
        for ($date = $startDate->copy(); $date <= $endDate; $date->addDay()) {
            $dateRange->push($date->format('Y-m-d'));
        }

        // Get Payment

        $paymentsPaidPerDay = PaymentHistory::selectRaw('DATE(created_at) as date, SUM(worth) as value')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('offer_state', 'paid')
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get()
            ->pluck('value', 'date');

        // Get Withdraw

        $withdrawPaidPerDay = Withdraw::selectRaw('DATE(date) as date, SUM(amount) as value')
            ->whereBetween('date', [$startDate, $endDate])
            ->where('status', '1')
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get()
            ->pluck('value', 'date');

        // Get Withdraw Affiliate

        $withdrawAffiliatePaidPerDay = WithdrawAffiliate::selectRaw('DATE(created_at) as date, SUM(amount) as value')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', '1')
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get()
            ->pluck('value', 'date');

        // Map values to the date range

        $payments = $dateRange->map(function ($date) use ($paymentsPaidPerDay) {
            return $paymentsPaidPerDay->get($date, 0);
        })->toArray();

        $withdraws = $dateRange->map(function ($date) use ($withdrawPaidPerDay) {
            return $withdrawPaidPerDay->get($date, 0);
        })->toArray();

        $withdrawsAffiliate = $dateRange->map(function ($date) use ($withdrawAffiliatePaidPerDay) {
            return $withdrawAffiliatePaidPerDay->get($date, 0);
        })->toArray();

        $labels = $dateRange->map(function ($date) {
            return Carbon::parse($date)->format('d/m/Y');
        })->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Depósitos pagos',
                    'data' => $payments,
                    'borderColor' => '#4ade80',
                    'backgroundColor' => 'rgba(75, 192, 192, 0.2)',
                ],
                [
                    'label' => 'Saques realizados',
                    'data' => $withdraws,
                    'borderColor' => 'rgba(255, 189, 3, 1)',
                    'backgroundColor' => 'rgba(255, 189, 3, 0.2)',
                ],
                [
                    'label' => 'Saques de afiliados',
                    'data' => $withdrawsAffiliate,
                    'borderColor' => 'rgba(231, 98, 0, 1)',
                    'backgroundColor' => 'rgba(231, 98, 0, 0.2)',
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
