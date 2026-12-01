<?php

namespace App\Filament\Clusters\Metrics\Pages;

use App\Models\User;
use Filament\Pages\Page;
use Filament\Tables\Table;
use App\Filament\Clusters\Metrics;
use Illuminate\Support\Facades\DB;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;

class Top100Withdraws extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'uni-money-withdrawal-o';

    protected static string $view = 'filament.clusters.metrics.pages.top100-withdraws';

    protected static ?string $cluster = Metrics::class;

    protected static ?string $navigationLabel = 'Saques';

    protected static ?string $title = 'TOP 100 saques';

    protected static ?string $navigationGroup = 'TOP 100';

    protected static ?int $navigationSort = 6;

    public function table(Table $table): Table
    {
        // Subquery para calcular o total sacado por usuário e limitar a 100
        $subQuery = User::select('users.id', 'users.name', 'users.email', DB::raw('SUM(withdraw.amount) as user_withdraws_sum_amount'))
            ->leftJoin('withdraw', function ($join) {
                $join->on('users.email', '=', 'withdraw.email')
                    ->where('withdraw.status', 1);
            })
            ->groupBy('users.id', 'users.name', 'users.email')
            ->having('user_withdraws_sum_amount', '>', 0)
            ->limit(100)
            ->orderByDesc('user_withdraws_sum_amount');

        // Main query para aplicar o ROW_NUMBER() e gerar o ranking
        $mainQuery = User::select('users_with_sums.*', DB::raw('ROW_NUMBER() OVER(ORDER BY user_withdraws_sum_amount DESC) as ranking'))
            ->fromSub($subQuery, 'users_with_sums')
            ->limit(100)
            ->orderBy('user_withdraws_sum_amount', 'desc');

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

                TextColumn::make('user_withdraws_sum_amount')
                    ->label('Total sacado')
                    ->color('success')
                    ->icon('heroicon-o-currency-dollar')
                    ->money('USD'),
            ])
            ->filters([
                // Filtros adicionais, se necessários
            ]);
    }
}
