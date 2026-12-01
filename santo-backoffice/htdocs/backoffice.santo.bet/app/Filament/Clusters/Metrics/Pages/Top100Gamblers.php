<?php

namespace App\Filament\Clusters\Metrics\Pages;

use App\Filament\Clusters\Metrics;
use App\Models\User;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class Top100Gamblers extends Page implements HasTable
{
    protected static ?string $navigationIcon = 'uni-user-circle-o';

    protected static string $view = 'filament.clusters.metrics.pages.top100-gamblers';

    protected static ?string $cluster = Metrics::class;

    protected static ?string $navigationLabel = 'Apostadores';

    protected static ?string $title = 'TOP 100 apostadores';

    protected static ?string $navigationGroup = 'TOP 100';

    use InteractsWithTable;

    public function table(Table $table): Table
    {
        $subQuery = User::select('users.id', 'users.name', 'users.email', DB::raw('COUNT(games_history.id) as bets_count'))
            ->limit(100)
            ->leftJoin('games_history', function ($join) {
                $join->on('users.id', '=', 'games_history.user_id')
                    ->where('games_history.action', 'bet');
            })
            ->groupBy('users.id', 'users.name', 'users.email')
            ->having('bets_count', '>', 0);

        $mainQuery = User::fromSub($subQuery, 'users_with_bets')
            ->select('users_with_bets.*', DB::raw('ROW_NUMBER() OVER(ORDER BY bets_count DESC) as ranking'))
            ->orderBy('bets_count', 'desc')
            ->limit(100);

        return $table
            ->query($mainQuery)
            ->columns([
                TextColumn::make('ranking')
                    ->label('Posição')
                    ->icon('heroicon-m-trophy')
                    ->color('warning')
                    ->getStateUsing(fn($record) => $record->ranking),

                TextColumn::make('name')
                    ->label('Jogador')
                    ->color('info')
                    ->icon('heroicon-o-user'),

                TextColumn::make('bets_count')
                    ->label('Total de apostas')
                    ->color('success')
                    ->numeric()
                    ->money('USD')
                    ->icon('heroicon-o-currency-dollar'),
            ]);
    }
}
