<?php

namespace App\Livewire;

use App\Models\PaymentHistory;
use App\Models\Withdraw;
use Carbon\Carbon;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MetricsStatsOne extends BaseWidget
{

    protected function getStats(): array
    {

        $paymentMetric = $this->getPayments();
        $withdrawMetric = $this->getWithdraw();

        $profit = $paymentMetric['paymentToday'] - $withdrawMetric['withdrawToday'];
        $profit = '$ ' . number_format($profit, 2, ',', '.');

        return [

            Stat::make('Ticket médio', $paymentMetric['display_payment'])
                ->icon('uni-ticket-o', IconPosition::After)
                ->chart([0, 0])
                ->color('success'),
            Stat::make('Média diária de saques', $withdrawMetric['display_withdrawToday'] ?? 0.00)
                ->icon('uni-money-insert-o', IconPosition::After)
                ->chart([0, 0])
                ->color('danger'),
            Stat::make('Lucro médio diário', $profit)
                ->icon('uni-money-bill-stack-o', IconPosition::After)
                ->chart([0, 0])
                ->color('info'),

        ];
    }

    protected function getPayments()
    {

        $countPayment = PaymentHistory::where('offer_state', 'paid')
            ->count();
        $sumPayment = PaymentHistory::where('offer_state', 'paid')
            ->sum('worth');


        if ($sumPayment > 0) {

            $payment_metric = $sumPayment / $countPayment;
        } else {
            $payment_metric = 0;
        }

        $payment_display = '$ ' . number_format($payment_metric, 2, ',', '.');

        // Média diária de Depositos

        $firstPaymentHistory = PaymentHistory::orderBy('created_at', 'asc')->first();

        if (!$firstPaymentHistory) {
            return [
                'paymentToday' => 0,
                'display_payment' => $payment_display,
            ];
        }

        $startDate = $firstPaymentHistory->created_at;
        $endDate = Carbon::now()->endOfDay();

        $totalPaymentHistory  = PaymentHistory::where('offer_state', 'paid')->whereBetween('created_at', [$startDate, $endDate])->sum('worth');
        $totalDays = $startDate->diffInDays($endDate) + 1;
        $averageDaily = $totalDays > 0 ? $totalPaymentHistory  / $totalDays : 0;

        return [
            'payment_media' => $payment_metric,
            'display_payment' => $payment_display,
            'paymentToday' => $averageDaily,
        ];
    }

    protected function getWithdraw()
    {
        $firstWithdraw = Withdraw::orderBy('date', 'asc')->first();

        if (!$firstWithdraw) {
            return [
                'withdrawToday' => 0,
            ];
        }

        $startDate = Carbon::parse($firstWithdraw->date)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        $totalWithdraw  = Withdraw::where('status', '1')->whereBetween('date', [$startDate, $endDate])->sum('amount');
        $totalDays = $startDate->diffInDays($endDate) + 1;
        $averageDaily = $totalDays > 0 ? $totalWithdraw  / $totalDays : 0;
        $displayAverageDaily = '$ ' . number_format($averageDaily, 2, ',', '.');

        return [
            'withdrawToday' => $averageDaily,
            'display_withdrawToday' => $displayAverageDaily,
        ];
    }
}
