<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UserPaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'userPayments';

    protected static ?string $title = 'Depósitos';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('paymentsUser')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('paymentsUser')
            ->defaultSort('created_at', 'DESC')
            ->columns([
                Tables\Columns\TextColumn::make('user')
                    ->label('Usuário'),
                Tables\Columns\IconColumn::make('offer_state')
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
                Tables\Columns\TextColumn::make('worth')
                    ->label('Valor')
                    ->numeric()
                    ->money('USD')
                    ->sortable()
                    ->color(function ($record) {
                        switch ($record->offer_state) {
                            case 'pending':
                                return 'warning';
                            case 'paid':
                                return 'success';
                            default:
                                return 'gray';
                        }
                    }),
                Tables\Columns\IconColumn::make('credited')
                    ->label('Creditado')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Data/hora')
                    ->dateTime('H:i:s d/m/y ')
                    ->sortable(),
                Tables\Columns\IconColumn::make('bonus')
                    ->boolean(),
                Tables\Columns\IconColumn::make('rollover')
                    ->boolean(),
            ])
            ->filters([
                //
            ])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
