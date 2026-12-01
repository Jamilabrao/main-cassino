<?php

namespace App\Filament\Resources\WithdrawAffiliateResource\Pages;

use App\Filament\Resources\WithdrawAffiliateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListWithdrawAffiliates extends ListRecords
{
    protected static string $resource = WithdrawAffiliateResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('Pendente')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '16')),
            'paid' => Tab::make('Pagos')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '1')),
            'rejected' => Tab::make('Recusado')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', '420')),
            'all' => Tab::make('Todos'),
        ];
    }
}
