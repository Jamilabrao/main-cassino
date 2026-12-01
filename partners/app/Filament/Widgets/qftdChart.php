<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\ChartWidget;
use Carbon\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class qftdChart extends ChartWidget
{
    protected static ?string $heading = 'QFTDs';

    protected static ?int $sort = 4;

    use InteractsWithPageFilters;

    protected function getData(): array
    {
        // Obtém o e-mail do usuário autenticado e a linha de base
        $authUser = Auth::user();
        $authEmail = $authUser->email;
        $baseline = is_numeric($authUser->baseline) ? $authUser->baseline : 0;

        $startDate = $this->filters['startDate'] ?? null;
        $endDate = $this->filters['endDate'] ?? null;

        if ($startDate !== null && $endDate !== null) {

            // Adiciona o horário de início e fim do dia para as datas
            $startDate = $startDate . ' 00:00:00';
            $endDate = $endDate . ' 23:59:59';

            $invitations = User::select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->where('inviter', $authEmail)
            ->where('deposit_sum', '>', $baseline)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();
        }else {

            $invitations = User::select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->where('inviter', $authEmail)
            ->where('deposit_sum', '>', $baseline)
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
                    'label' => 'Depósitos além da baseline',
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
