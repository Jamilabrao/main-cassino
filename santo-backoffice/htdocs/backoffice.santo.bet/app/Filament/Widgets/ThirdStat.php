<?php

namespace App\Filament\Widgets;

use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\PaymentHistory;
use App\Models\Withdraw;
use App\Models\WithdrawAffiliate;
use Filament\Forms\Components\Builder;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class ThirdStat extends BaseWidget
{
    use InteractsWithPageFilters;

    protected function getStats(): array
    {

        $totalDepositos = $this->getDepositos();
        $totalSaques = $this->getSaques();
        $totalLucro = $totalDepositos['valorTotalDepositos'] - $totalSaques['valorTotalSaques'] - $totalSaques['totalSaquesAff'];

        $SumWithdraw = $totalSaques['qtdTotalSaques'] + $totalSaques['qtdSaquesAff'];
        $SumAmountWithdraw = $totalSaques['valorTotalSaques'] + $totalSaques['totalSaquesAff'];

        $formattedValorTotalDepositos = '$ ' . number_format($totalDepositos['valorTotalDepositos'], 2, ',', '.');
        $formattedValorTotalSaques = '$ ' . number_format($SumAmountWithdraw, 2, ',', '.');
        $formattedValorTotalLucro = '$ ' . number_format($totalLucro, 2, ',', '.');

        return [
            Stat::make('Depósitos realizados', $formattedValorTotalDepositos)
                ->icon('heroicon-c-funnel', IconPosition::After)
                ->description("{$totalDepositos['qtdTotalDepositos']} depósitos recebidos")
                ->descriptionIcon('uni-money-withdraw-o', IconPosition::Before)
                ->chart([0, 0])
                ->color('success'),

            Stat::make('Saques realizados', $formattedValorTotalSaques)
                ->icon('heroicon-c-funnel', IconPosition::After)
                ->description("{$SumWithdraw} saques enviados")
                ->descriptionIcon('uni-money-insert-o', IconPosition::Before)
                ->chart([0, 0])
                ->color('danger'),

            Stat::make('FTD', $totalDepositos['totalDep'])
                ->description("{$totalDepositos['totalDep']} hoje")
                ->descriptionIcon('heroicon-m-banknotes', IconPosition::Before)
                ->chart([0, 0])
                ->color('success'),

            Stat::make('Lucro total', $formattedValorTotalLucro)
                ->icon('heroicon-c-funnel', IconPosition::After)
                ->description("Valor total do lucro")
                ->descriptionIcon('heroicon-m-banknotes', IconPosition::Before)
                ->chart([0, 0])
                ->color('success'),
        ];
    }

    protected function getDepositos()
    {

        $startDate = $this->filters['Start Date'] ?? null;
        $endDate = $this->filters['End Date'] ?? null;

        if ($startDate !== null && $endDate !== null) {
            // Adiciona o horário de início e fim do dia para as datas
            $startDate = $startDate . ' 00:00:00';
            $endDate = $endDate . ' 23:59:59';

            $totalDep = PaymentHistory::whereBetween('created_at', [$startDate, $endDate])
                ->count();
            $qtdTotalDepositos = PaymentHistory::whereBetween('created_at', [$startDate, $endDate])
                ->where('offer_state', 'paid')
                ->count();
            $valorTotalDepositos = PaymentHistory::whereBetween('created_at', [$startDate, $endDate])
                ->where('offer_state', 'paid')
                ->sum('worth');
        } else {
            $totalDep = PaymentHistory::count();
            $qtdTotalDepositos = PaymentHistory::where('offer_state', 'paid')->count();
            $valorTotalDepositos = PaymentHistory::where('offer_state', 'paid')->sum('worth');
            $percentagePaid = $totalDep > 0 ? number_format(($qtdTotalDepositos / $totalDep) * 100, 0) : 0;
        }

        $percentagePaid = $totalDep > 0 ? number_format(($qtdTotalDepositos / $totalDep) * 100, 0) : 0;

        return [

            'qtdTotalDepositos' => $qtdTotalDepositos,
            'valorTotalDepositos' => $valorTotalDepositos,
            'totalDep' => $totalDep,
            'percentagePaid' => $percentagePaid

        ];
    }

    protected function getSaques()
    {

        $startDate = $this->filters['Start Date'] ?? null;
        $endDate = $this->filters['End Date'] ?? null;

        if ($startDate !== null && $endDate !== null) {
            // Adiciona o horário de início e fim do dia para as datas
            $startDate = $startDate . ' 00:00:00';
            $endDate = $endDate . ' 23:59:59';

            $qtdTotalSaques = Withdraw::whereBetween('date', [$startDate, $endDate])
                ->where('status', '1')
                ->count();
            $valorTotalSaques = Withdraw::whereBetween('date', [$startDate, $endDate])
                ->where('status', '1')
                ->sum('amount');

            $qtdTotalSaquesAff = WithdrawAffiliate::whereBetween('created_at', [$startDate, $endDate])
                ->where('status', '1')
                ->count();

            $valorTotalSaquesAff = WithdrawAffiliate::whereBetween('created_at', [$startDate, $endDate])
                ->where('status', '1')
                ->sum('amount');
        } else {
            $qtdTotalSaques = Withdraw::where('status', '1')->count();
            $valorTotalSaques = Withdraw::where('status', '1')->sum('amount');
            $qtdTotalSaquesAff = WithdrawAffiliate::where('status', '1')->count();
            $valorTotalSaquesAff = WithdrawAffiliate::where('status', '1')->sum('amount');
        }


        return [
            'qtdTotalSaques' => $qtdTotalSaques,
            'valorTotalSaques' => $valorTotalSaques,
            'qtdSaquesAff' => $qtdTotalSaquesAff,
            'totalSaquesAff' => $valorTotalSaquesAff
        ];
    }
}
