<?php

namespace App\Filament\Resources\WithdrawResource\Pages;

use App\Filament\Resources\PaymentHistoryResource\Widgets\DepositStatsWidget;
use App\Filament\Resources\WithdrawResource;
use App\Filament\Resources\WithdrawResource\Widgets\WithdrawStatsWidget;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListWithdraws extends ListRecords
{
    protected static string $resource = WithdrawResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            WithdrawStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [

            'pending' => Tab::make('Pendente')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '16'))
                ->badge(
                    fn() =>
                    WithdrawResource::getModel()::where('status', 16)->count()
                ),
            'paid' => Tab::make('Pagos')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '1')),
            'rejected' => Tab::make('Recusado')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '420')),
            'all' => Tab::make('Todos'),
        ];
    }
}
