<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Models\WithdrawAffiliate;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class firstStats extends BaseWidget
{
    use InteractsWithPageFilters;

    protected function getStats(): array
    {
        $getWithdrawDeposit = $this->getWithdrawDeposit();
        $getCpaRevSum = $this->getSumFilter();
        $commission = $getCpaRevSum['totalCpaSum'] + $getCpaRevSum['totalRevSum'];
        $formatedComission = 'R$ ' . number_format($commission, 2, ',', '.');
        $formatedSumWithdraw = 'R$ ' . number_format($getWithdrawDeposit['sumWithdraw'], 2, ',', '.');
        $formatedSumDeposits = 'R$ ' . number_format($getWithdrawDeposit['sumInvitedDeposit'], 2, ',', '.');


        return [
            Stat::make('Comissão Ganha', $formatedComission)
            ->icon('heroicon-c-funnel', IconPosition::After)
            ->description("Comissão Ganha")
            ->descriptionIcon('uni-money-bill-stack-o', IconPosition::Before)
            ->chart([0, 0])
            ->color('success'),

            Stat::make('Saques Realizados', $formatedSumWithdraw)
            ->icon('heroicon-c-funnel', IconPosition::After)
            ->description($getWithdrawDeposit['totalWithdraw'] . " Saques Realizados")
            ->descriptionIcon('uni-money-withdrawal-o', IconPosition::Before)
            ->chart([0, 0])
            ->color('primary'),

            Stat::make('Depósitos Tragos', $formatedSumDeposits)
            ->icon('heroicon-c-funnel', IconPosition::After)
            ->description($getWithdrawDeposit['totalInvitedDeposit'] . " Depósitos Tragos")
            ->descriptionIcon('uni-money-withdraw-o', IconPosition::Before)
            ->chart([0, 0])
            ->color('primary'),
        ];

    }

    public function getSumFilter(){

        $startDate = $this->filters['startDate'] ?? null;
        $endDate = $this->filters['endDate'] ?? null;

        if ($startDate !== null && $endDate !== null) {

            $startDate = $startDate . ' 00:00:00';
            $endDate = $endDate . ' 23:59:59';

            $totalCpaSum = DB::table('affiliate_transactions')
                ->where('affiliate_email', auth()->user()->email)
                ->where('affiliate_method', 'cpa')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('affiliate_rewards');


            $totalRevSum = DB::table('affiliate_transactions')
                ->where('affiliate_email', auth()->user()->email)
                ->where('affiliate_method', 'rev')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('affiliate_rewards');

        }else{

            $totalCpaSum = auth()->user()->cpa_sum;

            $totalRevSum = auth()->user()->rev_sum;

        }

        return[
            'totalCpaSum' =>  $totalCpaSum,
            'totalRevSum' => $totalRevSum
        ];

    }

    function getWithdrawDeposit(){

        $startDate = $this->filters['startDate'] ?? null;
        $endDate = $this->filters['endDate'] ?? null;

        if ($startDate !== null && $endDate !== null) {

            $startDate = $startDate . ' 00:00:00';
            $endDate = $endDate . ' 23:59:59';

            $totalWithdraw = WithdrawAffiliate::where('email', auth()->user()->email)
                ->where('status', 1)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();

            $totalSumWithdraw = WithdrawAffiliate::where('email', auth()->user()->email)
                ->where('status', 1)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('amount');

            $totalInvitedDeposit =  DB::table('users')
                ->where(['inviter' => auth()->user()->email])
                ->whereBetween('created_at', [$startDate, $endDate])
                ->where('deposit_sum', '>', 0)
                ->count();

            $totalInvitedDepositSum =  DB::table('users')
                ->where(['inviter' => auth()->user()->email])
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('deposit_sum');

        }else {

            $totalWithdraw = WithdrawAffiliate::where('email', auth()->user()->email)
                ->where('status', 1)
                ->count();

            $totalSumWithdraw = WithdrawAffiliate::where('email', auth()->user()->email)
                ->where('status', 1)
                ->sum('amount');

            $totalInvitedDeposit = auth()->user()->invited_deposit;
            $totalInvitedDepositSum = auth()->user()->invited_deposit_sum;

        }

        return[
            'totalWithdraw' =>  $totalWithdraw,
            'sumWithdraw'   => $totalSumWithdraw,
            'totalInvitedDeposit' => $totalInvitedDeposit,
            'sumInvitedDeposit'   => $totalInvitedDepositSum,
        ];

    }

}
