<?php

namespace App\Filament\Resources\PaymentHistoryResource\Pages;

use App\Filament\Resources\PaymentHistoryResource;
use App\Filament\Resources\PaymentHistoryResource\Widgets\DepositStatsWidget;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPaymentHistories extends ListRecords
{
    protected static string $resource = PaymentHistoryResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            DepositStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Todos'),
            'paid' => Tab::make('Pagos')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('offer_state', 'paid')),
            'pending' => Tab::make('Pendente')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('offer_state', 'pending')),
        ];
    }
}
