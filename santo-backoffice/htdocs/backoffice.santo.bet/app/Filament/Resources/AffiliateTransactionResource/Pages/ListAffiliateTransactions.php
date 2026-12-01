<?php

namespace App\Filament\Resources\AffiliateTransactionResource\Pages;

use App\Filament\Resources\AffiliateTransactionResource;
use Illuminate\Database\Eloquent\Builder;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;

class ListAffiliateTransactions extends ListRecords
{
    protected static string $resource = AffiliateTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        return [
            'affiliate' => Tab::make('Afiliado')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('affiliate_method', '!=', 'sub-cpa')
                    ->where('affiliate_method', '!=', 'sub-rev')),
            'sub-affiliate' => Tab::make('Subafiliado')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('affiliate_method', '!=', 'cpa')
                    ->where('affiliate_method', '!=', 'rev')),
            'all' => Tab::make('Todos'),
        ];
    }
}
