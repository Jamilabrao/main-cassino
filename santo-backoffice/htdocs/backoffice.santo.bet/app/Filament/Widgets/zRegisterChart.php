<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\DB;

class zRegisterChart extends ChartWidget
{
    protected static ?string $heading = 'Cadastros';

    use InteractsWithPageFilters;

    protected function getData(): array
    {

        $startDate = $this->filters['startDate'] ?? null;
        $endDate = $this->filters['endDate'] ?? null;

        if ($startDate !== null && $endDate !== null) {

            // Adiciona o horário de início e fim do dia para as datas
            $startDate = $startDate . ' 00:00:00';
            $endDate = $endDate . ' 23:59:59';

            $registers = User::select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('date')
                ->orderBy('date', 'asc')
                ->get();
        } else {
            $registers = User::select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                ->groupBy('date')
                ->orderBy('date', 'asc')
                ->get();
        };

        // Formata os dados para o gráfico
        $labels = $registers->pluck('date')->map(function ($date) {
            return Carbon::parse($date)->format('d/m/Y');
        })->toArray();

        $data = $registers->pluck('count')->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Usuários cadastrados',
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
}
