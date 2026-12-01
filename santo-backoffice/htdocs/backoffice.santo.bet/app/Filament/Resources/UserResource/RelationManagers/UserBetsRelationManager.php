<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use App\Models\GamesHistory;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UserBetsRelationManager extends RelationManager
{
    protected static string $relationship = 'userBets';

    protected static ?string $title = 'Apostas';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('betsUser')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('betsUser')
            ->defaultSort('created_at', 'DESC')
            ->columns([
                Tables\Columns\TextColumn::make('user.email')
                    ->icon('heroicon-o-identification')
                    ->label('E-mail do usuário'),
                Tables\Columns\TextColumn::make('amount')
                    ->color('success')
                    ->label('Valor')
                    ->numeric()
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('provider')
                    ->label('Provedor')
                    ->searchable(),
                Tables\Columns\TextColumn::make('game')
                    ->formatStateUsing(fn(GamesHistory $record) => $record->game()?->name ?? $record->game)
                    ->label('Jogo'),
                Tables\Columns\TextColumn::make('action')
                    ->label('Ação')
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'bet' => 'Aposta',
                        'win' => 'Ganhou',
                        'loss' => 'Perdeu',
                    })
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'bet' => 'warning',
                        'win' => 'success',
                        'loss' => 'danger',
                    }),
                Tables\Columns\TextColumn::make('round_id')
                    ->label('ID da rodada')
                    ->searchable(),
                Tables\Columns\IconColumn::make('demo')
                    ->label('Rodada demo')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Data')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
