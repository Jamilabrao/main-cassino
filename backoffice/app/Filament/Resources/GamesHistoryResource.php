<?php

// dev

namespace App\Filament\Resources;

use App\Filament\Resources\GamesHistoryResource\Pages;
use App\Filament\Resources\GamesHistoryResource\RelationManagers;
use App\Models\GamesHistory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class GamesHistoryResource extends Resource
{
    protected static function getResourcePolicy()
    {
        return \App\Policies\GamesHistoryPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    protected static ?string $model = GamesHistory::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationLabel = 'Apostas';

    protected static ?string $modelLabel = 'Apostas';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationGroup = 'Financeiro';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'DESC')
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('user.email')
                    ->icon('heroicon-o-user')
                    ->label('E-mail')
                    ->searchable()
                    ->url(fn($record) => url("admin/users/{$record->user_id}/edit")),
                Tables\Columns\TextColumn::make('amount')
                    ->color('success')
                    ->color(function ($record) {
                        switch ($record->action) {
                            case 'bet':
                                return 'warning';
                            case 'win':
                                return 'success';
                            case 'loss':
                                return 'danger';
                            default:
                                return 'gray';
                        }
                    })
                    ->label('Valor')
                    ->numeric()
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('provider')
                    ->label('Provedor')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('game')
                    ->formatStateUsing(fn(GamesHistory $record) => $record->game()?->name ?? $record->game)
                    ->weight(FontWeight::Bold)
                    ->label('Jogo'),
                Tables\Columns\TextColumn::make('action')
                    ->label('Ação')
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'bet' => 'Aposta',
                        'win' => 'Ganhou',
                        'loss' => 'Perda',
                    })
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'bet' => 'warning',
                        'win' => 'success',
                        'loss' => 'danger',
                    }),
                Tables\Columns\TextColumn::make('round_id')
                    ->label('ID')
                    ->placeholder('N/A')
                    ->searchable(),
                Tables\Columns\IconColumn::make('demo')
                    ->label('Demo')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Data/hora')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGamesHistories::route('/'),
        ];
    }
}
