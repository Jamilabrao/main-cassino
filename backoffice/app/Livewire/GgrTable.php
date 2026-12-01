<?php

namespace App\Livewire;

use App\Models\GgrPayHistory;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class GgrTable extends BaseWidget
{

    protected static ?string $model = GgrPayHistory::class;

    public function table(Table $table): Table

    {

        return $table
            ->query(
                function () {

                    return GgrPayHistory::query();
                }
            )
            ->heading('Pagamentos informados')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('amount')
                    ->label('Valor depositado')
                    ->money('USD'),


                IconColumn::make('offer_state')
                    ->label('Status')
                    ->icon(fn(string $state): string => match ($state) {
                        'pending' => 'heroicon-o-clock',
                        'paid' => 'heroicon-o-check-circle',
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'pending' => 'warning',
                        'paid' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('Data/hora')
                    ->date('H:i:s d/m/y')
            ]);
    }
}
