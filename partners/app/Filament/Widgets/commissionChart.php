<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use Filament\Support\RawJs;
use App\Models\AffiliateTransaction;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Filament\Widgets\Concerns\InteractsWithPageFilters;


class commissionChart extends ChartWidget
{
    protected static ?string $heading = 'Comissão';

    protected static ?int $sort = 1;

    protected static string $color = 'success';

    use InteractsWithPageFilters;

    protected function getData(): array
    {

        $authEmail = Auth::user()->email;

        $startDate = $this->filters['startDate'] ?? null;
        $endDate = $this->filters['endDate'] ?? null;

        if ($startDate !== null && $endDate !== null) {
            // Adiciona o horário de início e fim do dia para as datas
            $startDate = Carbon::parse($startDate)->startOfDay();
            $endDate = Carbon::parse($endDate)->endOfDay();

            $cpa = AffiliateTransaction::select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(affiliate_rewards) as sum'))
                ->where('affiliate_email', $authEmail)
                ->whereIn('affiliate_method', ['cpa', 'rev'])
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('date', 'asc')
                ->get();
        } else {
            $cpa = AffiliateTransaction::select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(affiliate_rewards) as sum'))
                ->where('affiliate_email', $authEmail)
                ->whereIn('affiliate_method', ['cpa', 'rev'])
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('date', 'asc')
                ->get();
        }

        $labels = $cpa->pluck('date')->map(function ($date) {
            return Carbon::parse($date)->format('d/m/Y');
        })->toArray();

        $data = $cpa->pluck('sum')->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Ganhos Comissão',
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
                                return 'R$ ' + value.toFixed(2).replace('.', ',');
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
                                    label += 'R$ ' + context.parsed.y.toFixed(2).replace('.', ',');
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
