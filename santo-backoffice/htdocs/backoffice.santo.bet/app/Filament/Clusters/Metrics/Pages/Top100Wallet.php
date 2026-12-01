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

class Top100Wallet extends Page implements HasTable
{
    protected static ?string $navigationIcon = 'uni-wallet-o';

    protected static string $view = 'filament.clusters.metrics.pages.top100-wallet';

    protected static ?string $cluster = Metrics::class;

    protected static ?string $title = 'Saldo';

    protected static ?string $navigationGroup = 'TOP 100';

    protected static ?int $navigationSort = 5;

    use InteractsWithTable;

    public function table(Table $table): Table
    {
        // Subquery para calcular o saldo total e ordenar por saldo
        $subQuery = User::select(
            'users.id',
            'users.name',
            'users.email',
            'users.wallet',
            'users.wallet_bonus',
            'users.referRewards',
            DB::raw('users.wallet + users.wallet_bonus as total_balance')
        )
            ->where('wallet', '>', 0)
            ->limit(100)
            ->orderByDesc('total_balance');

        // Main query para adicionar o ROW_NUMBER() e gerar o ranking
        $mainQuery = User::select(
            'users_with_balance.*',
            DB::raw('ROW_NUMBER() OVER(ORDER BY total_balance DESC) as ranking')
        )
            ->fromSub($subQuery, 'users_with_balance')
            ->limit(100)
            ->orderBy('total_balance', 'desc');

        return $table
            ->query($mainQuery)
            ->columns([
                TextColumn::make('ranking')
                    ->label('Posição')
                    ->icon('heroicon-m-trophy')
                    ->color('warning'),

                TextColumn::make('name')
                    ->label('Jogador')
                    ->color('info')
                    ->icon('heroicon-o-user'),

                TextColumn::make('wallet')
                    ->label('Saldo real')
                    ->color('success')
                    ->icon('heroicon-o-currency-dollar')
                    ->money('USD'),

                TextColumn::make('wallet_bonus')
                    ->label('Saldo de bônus')
                    ->color('warning')
                    ->icon('heroicon-o-currency-dollar')
                    ->money('USD'),

                TextColumn::make('total_balance')
                    ->label('Saldo total')
                    ->color('info')
                    ->icon('heroicon-o-currency-dollar')
                    ->money('USD'),

                TextColumn::make('referRewards')
                    ->label('Comissão')
                    ->color('primary')
                    ->icon('heroicon-o-currency-dollar')
                    ->money('USD'),
            ]);
    }
}
