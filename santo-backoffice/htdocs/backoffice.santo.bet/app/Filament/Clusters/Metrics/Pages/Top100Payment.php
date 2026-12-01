<?php

namespace App\Filament\Clusters\Metrics\Pages;

use App\Filament\Clusters\Metrics;
use App\Models\User;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Table;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Facades\DB;

class Top100Payment extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $cluster = Metrics::class;

    protected static string $view = 'filament.clusters.metrics.pages.top100-payment';

    protected static ?string $navigationIcon = 'uni-money-withdraw-o';

    protected static ?string $navigationLabel = 'Depósitos';

    protected static ?string $title = 'TOP 100 depósitos';

    protected static ?string $navigationGroup = 'TOP 100';

    protected static ?int $navigationSort = 5;

    public function table(Table $table): Table
    {
        // Subquery para selecionar os 100 maiores depositantes
        $subQuery = User::select('users.id', 'users.name', 'users.email', 'deposit_sum')
            ->where('deposit_sum', '>', 0)
            ->limit(100)
            ->orderByDesc('deposit_sum');

        // Main query para adicionar o ROW_NUMBER() e ordenar
        $mainQuery = User::select('users_with_deposits.*', DB::raw('ROW_NUMBER() OVER(ORDER BY deposit_sum DESC) as ranking'))
            ->fromSub($subQuery, 'users_with_deposits')
            ->limit(100)
            ->orderBy('deposit_sum', 'desc');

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

                TextColumn::make('deposit_sum')
                    ->label('Total depositado')
                    ->color('success')
                    ->money('USD')
                    ->icon('heroicon-o-currency-dollar'),
            ]);
    }
}
