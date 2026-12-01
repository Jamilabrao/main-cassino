<?php

namespace App\Filament\Widgets;

use App\Models\Withdraw;
use Filament\Support\RawJs;
use Illuminate\Support\Carbon;
use App\Models\PaymentHistory;
use App\Models\WithdrawAffiliate;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class zProfitChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?string $heading = 'Lucros';
    protected static string $color = 'success';

    protected function getData(): array
    {
        $startDate = $this->filters['startDate'] ?? null;
        $endDate = $this->filters['endDate'] ?? null;

        if ($startDate !== null && $endDate !== null) {
            $startDate = Carbon::parse($startDate)->startOfDay();
            $endDate = Carbon::parse($endDate)->endOfDay();
        } else {
            $startDate = Carbon::now()->subDays(30)->startOfDay();
            $endDate = Carbon::now()->endOfDay();
        }

        $dailyProfits = [];

        $period = Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate));
        for ($i = 0; $i <= $period; $i++) {
            $date = Carbon::parse($startDate)->addDays($i)->format('Y-m-d');
            $dailyProfits[$date] = 0;
        }

        $paymentHistories = PaymentHistory::select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(worth) as sum'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('offer_state', 'paid')
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get();

        foreach ($paymentHistories as $payment) {
            $date = Carbon::parse($payment->date)->format('Y-m-d');
            $dailyProfits[$date] += $payment->sum;
        }

        $withdraws = Withdraw::select(DB::raw('DATE(date) as date'), DB::raw('SUM(amount) as sum'))
            ->whereBetween('date', [$startDate, $endDate])
            ->where('status', 1)
            ->groupBy(DB::raw('DATE(date)'))
            ->get();

        foreach ($withdraws as $withdraw) {
            $date = Carbon::parse($withdraw->date)->format('Y-m-d');
            $dailyProfits[$date] -= $withdraw->sum;
        }

        $withdrawAffiliates = WithdrawAffiliate::select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(amount) as sum'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 1)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get();

        foreach ($withdrawAffiliates as $withdrawAffiliate) {
            $date = Carbon::parse($withdrawAffiliate->date)->format('Y-m-d');
            $dailyProfits[$date] -= $withdrawAffiliate->sum;
        }

        $labels = array_keys($dailyProfits);
        $data = array_values($dailyProfits);

        return [
            'datasets' => [
                [
                    'label' => 'Lucro diário',
                    'data' => $data,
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
