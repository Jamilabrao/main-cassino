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

class Top100Losers extends Page implements HasTable
{
    protected static ?string $navigationIcon = 'uni-money-bill-slash-o';

    protected static string $view = 'filament.clusters.metrics.pages.top100-losers';

    protected static ?string $cluster = Metrics::class;

    protected static ?string $navigationLabel = 'Perdas';

    protected static ?string $title = 'TOP 100 maiores perdas';

    protected static ?string $navigationGroup = 'TOP 100';

    use InteractsWithTable;

    public function table(Table $table): Table
    {
        $subQuery = User::select(
            'users.id',
            'users.name',
            'users.email',

            DB::raw('
                SUM(CASE WHEN games_history.action = "bet" THEN games_history.amount ELSE 0 END) +
                SUM(CASE WHEN games_history.action = "loss" THEN games_history.amount ELSE 0 END) -
                SUM(CASE WHEN games_history.action = "win" THEN games_history.amount ELSE 0 END) as total_loss_amount
            ')
        )
            ->limit(100)
            ->leftJoin('games_history', 'users.id', '=', 'games_history.user_id')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->having('total_loss_amount', '>', 0);

        $mainQuery = User::select('users_with_losses.*', DB::raw('ROW_NUMBER() OVER(ORDER BY total_loss_amount DESC) as ranking'))
            ->fromSub($subQuery, 'users_with_losses')
            ->orderBy('total_loss_amount', 'desc')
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
                    ->label('Jogadores')
                    ->color('info')
                    ->icon('heroicon-o-user'),

                TextColumn::make('total_loss_amount')
                    ->label('Total de perdas')
                    ->color('danger')
                    ->icon('heroicon-o-currency-dollar')
                    ->money('USD'),
            ]);
    }
}
