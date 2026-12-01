<?php

namespace App\Filament\Resources\UserResource\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Carbon\{Carbon, CarbonPeriod};

class UsersStatsWidget extends BaseWidget
{
    protected static ?string $pollingInterval = null;

    protected function getStats(): array
    {
        return [
            $this->getTodayRegistrationsWidget(),
            $this->getWeekRegistrationsWidget(),
            $this->getTotalUserWidget(),
        ];
    }

    protected function getTodayRegistrationsWidget(): Stat
    {
        $todayCount = DB::table('users')
            ->whereDate('created_at', today())
            ->count();
        $yesterdayCount = DB::table('users')
            ->whereDate('created_at', today()->subDay())
            ->count();

        return Stat::make('Cadastros hoje', $todayCount)
            ->description('Cadastros ontem: ' . $yesterdayCount)
            ->descriptionColor('gray')
            ->chart([$yesterdayCount, $todayCount])
            ->color($todayCount >= $yesterdayCount ? 'success' : 'gray');
    }

    protected function getWeekRegistrationsWidget(): Stat
    {
        $thisWeekDBResult = DB::table('users')
            ->whereBetween('created_at', [today()->startOfWeek(), today()->endOfWeek()])
            ->get();
        $lastWeekCount = DB::table('users')
            ->whereBetween('created_at', [today()->startOfWeek()->subWeek(), today()->endOfWeek()->subWeek()])
            ->count();

        $thisWeekCount = $thisWeekDBResult->count();
        $chart = [];

        $thisWeekPeriod = CarbonPeriod::create(today()->startOfWeek(), today());
        foreach ($thisWeekPeriod as $day) {
            $chart[$day->format('Y-m-d')] = 0;
        }
        $thisWeekDBResultGrouped = $thisWeekDBResult->groupBy(fn($row) => (new Carbon($row->created_at))->format('Y-m-d'));
        foreach ($thisWeekDBResultGrouped as $day => $items) {
            $chart[$day] = $items?->count() ?? 0;
        }
        $chart = array_values($chart);

        return Stat::make('Cadastros nesta semana', $thisWeekCount)
            ->description('Semana passada: ' . $lastWeekCount)
            ->descriptionColor('gray')
            ->color($thisWeekCount >= $lastWeekCount ? 'success' : 'gray')
            ->chart($chart);
    }

    protected function getTotalUserWidget(): Stat
    {
        $totalUsers = DB::table('users')->count();

        return Stat::make('Total', $totalUsers)
            ->description('Total de usuários cadastrados')
            ->descriptionColor('gray');
    }
}
