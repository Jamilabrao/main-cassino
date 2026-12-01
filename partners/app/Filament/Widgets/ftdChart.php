<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ftdChart extends ChartWidget
{
    protected static ?string $heading = 'FTDs';

    protected static ?int $sort = 3;

    use InteractsWithPageFilters;

    protected function getData(): array
    {
        // Obtém o e-mail do usuário autenticado
        $authEmail = Auth::user()->email;

        $startDate = $this->filters['startDate'] ?? null;
        $endDate = $this->filters['endDate'] ?? null;

        if ($startDate !== null && $endDate !== null) {

            // Adiciona o horário de início e fim do dia para as datas
            $startDate = $startDate . ' 00:00:00';
            $endDate = $endDate . ' 23:59:59';

            $invitations = User::select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->where('inviter', $authEmail)
            ->where('deposit_sum', '>', 0)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();


        }else {

            $invitations = User::select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->where('inviter', $authEmail)
            ->where('deposit_sum', '>', 0)
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        }


        // Formata as datas para o formato Dia/Mês/Ano
        $labels = $invitations->pluck('date')->map(function ($date) {
            return Carbon::parse($date)->format('d/m/Y');
        })->toArray();

        $data = $invitations->pluck('count')->toArray();

        return [
            'datasets' => [
                [

                    'label' => 'Usuários que depositaram',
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
