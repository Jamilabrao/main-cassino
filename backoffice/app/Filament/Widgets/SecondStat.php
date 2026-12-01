<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Support\Enums\IconPosition;
use App\Models\PaymentHistory;
use App\Models\User;
use App\Models\Config;
use App\Models\Withdraw;
use Carbon\Carbon;

class SecondStat extends BaseWidget
{

    protected function getStats(): array
    {

        $paymentToday = $this->getPaymentToday();
        $userToday = $this->getRegisterToday();
        $getConfig = $this->getConfig();
        $withdraw = $this->getWithdraw();

        return [
            Stat::make('PIX recebido hoje', $paymentToday['formattedAmount'])
                ->description(
                    "{$paymentToday['totalCountPaid']} pagamentos recebidos"
                )
                ->descriptionIcon('si-pix', IconPosition::Before)
                ->chart([0, 0])
                ->color('success'),

            Stat::make('PIX enviado hoje', $withdraw['WithdrawTodayTotal'])
                ->description("{$withdraw['WithdrawPaidTodayCount']} pagamentos feitos")
                ->descriptionIcon('si-pix', IconPosition::Before)
                ->chart([0, 0])
                ->color('danger'),

            Stat::make('PIX gerado hoje', $paymentToday['totalCount'])
                ->description("{$paymentToday['percentagePaid']}% pagos")
                ->descriptionIcon('si-pix', IconPosition::Before)
                ->chart([0, 0])
                ->color('success'),
            Stat::make('Usuários cadastrados hoje', $userToday['totalCount'])
                ->description(
                    "{$paymentToday['registerPayment']} depositaram ( {$paymentToday['percentageRegisterPaid']}% )"
                )
                ->descriptionIcon('uni-money-withdraw-o', IconPosition::Before)
                ->chart([0, 0])
                ->color('success'),
        ];
    }

    protected function getPaymentToday()
    {

        $getUserStats = $this->getRegisterToday();
        $userEmail = $getUserStats['emailToday'];

        $totalPaymentAmountToday = PaymentHistory::where('offer_state', 'paid')
            ->whereDate('created_at', Carbon::today())
            ->sum('worth');

        $formattedTotalWithdrawAmountToday = '$ ' . number_format($totalPaymentAmountToday, 2, ',', '.');

        $totalRecordsToday = PaymentHistory::whereDate('created_at', Carbon::today())->count();

        $totalPaymentTodayCountPaid = PaymentHistory::where('offer_state', 'paid')
            ->whereDate('created_at', Carbon::today())
            ->count();

        $totalPaymentTodayCountPending = PaymentHistory::where('offer_state', 'pending')
            ->whereDate('created_at', Carbon::today())
            ->count();

        $totalPaymentUserRegister = PaymentHistory::where('offer_state', 'paid')
            ->whereDate('created_at', Carbon::today())
            ->whereIn('user', $userEmail)
            ->distinct()
            ->count('user', $userEmail);

        $percentagePaid = $totalRecordsToday > 0 ? number_format(($totalPaymentTodayCountPaid / $totalRecordsToday) * 100, 0) : 0;


        $percentageRegisterPaid = $getUserStats['totalCount'] > 0 ? number_format(($totalPaymentUserRegister / $getUserStats['totalCount']) * 100, 0) : 0;

        return [
            'formattedAmount' => $formattedTotalWithdrawAmountToday,
            'totalCount' => $totalRecordsToday,
            'totalCountPending' => $totalPaymentTodayCountPending,
            'totalCountPaid' => $totalPaymentTodayCountPaid,
            'percentagePaid' => $percentagePaid,
            'percentageRegisterPaid' => $percentageRegisterPaid,
            'registerPayment' => $totalPaymentUserRegister
        ];
    }

    protected function getRegisterToday()
    {

        $totalUserToday = User::whereDate('created_at', Carbon::today())->count();

        $emailToday = User::whereDate('created_at', Carbon::today())->pluck('email')->toArray();


        return [
            'totalCount' => $totalUserToday,
            'emailToday' => $emailToday
        ];
    }

    protected function getConfig()
    {

        $config = Config::first();

        return [
            'ggr' => $config->ggr_percent
        ];
    }

    protected function getWithdraw()
    {

        $WithdrawTodayTotal = Withdraw::where('status', '1')
            ->whereDate('date', Carbon::today())
            ->sum('amount');

        $WithdrawPaidTodayCount = Withdraw::where('status', '1')
            ->whereDate('date', Carbon::today())
            ->count();

        $formattedWithdrawTodayTotal = '$ ' . number_format($WithdrawTodayTotal, 2, ',', '.');

        return [
            'WithdrawTodayTotal' => $formattedWithdrawTodayTotal,
            'WithdrawPaidTodayCount' => $WithdrawPaidTodayCount,
        ];
    }
}
