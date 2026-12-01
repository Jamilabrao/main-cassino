<?php

namespace App\Livewire;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use App\Models\betnetView;

class GgrProvider extends BaseWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->query(
                function () {
                    return betnetView::query()->orderBy('provider', 'asc');
                }
            )
            ->heading('Extrato GGR')
            ->columns([
                Tables\Columns\TextColumn::make('provider')->label('Provedor'),
                Tables\Columns\TextColumn::make('net_loss')
                    ->money('USD')
                    ->label('Valor perdido'),
                Tables\Columns\TextColumn::make('net_loss_ggr')
                    ->money('USD')
                    ->label('GGR cobrado')
                    ->getStateUsing(fn($record) => $record->net_loss_ggr),
            ]);
    }
}
