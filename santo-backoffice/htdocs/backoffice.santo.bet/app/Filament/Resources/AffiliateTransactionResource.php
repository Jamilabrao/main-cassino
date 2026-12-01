<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AffiliateTransactionResource\Pages;
use App\Models\AffiliateTransaction;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Filters\SelectFilter;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;

class AffiliateTransactionResource extends Resource
{
    protected static ?string $model = AffiliateTransaction::class;

    protected static ?string $navigationIcon = 'uni-user-arrows-o';

    protected static ?string $navigationLabel = 'Relatório';

    protected static ?string $modelLabel = 'Relatório de afiliados';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationGroup = 'Área de afiliados';

    protected static function getResourcePolicy()
    {
        return \App\Policies\AffiliateTransactionPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'DESC')
            ->columns([
                Tables\Columns\TextColumn::make('affiliate_email')
                    ->label('Afiliado')
                    ->icon('uni-user-md-o')
                    ->url(fn($record) => url("admin/users/{$record->affiliate_id}/edit"))
                    ->openUrlInNewTab()
                    ->searchable(),
                Tables\Columns\TextColumn::make('indicated_email')
                    ->label('Indicado')
                    ->icon('uni-users-alt-o')
                    ->url(fn($record) => url("admin/users/{$record->indicated_id}/edit"))
                    ->openUrlInNewTab()
                    ->searchable(),
                Tables\Columns\TextColumn::make('transaction_value')
                    ->label('Valor')
                    ->numeric()
                    ->money('USD')
                    ->sortable()
                    ->colors([
                        'success' => fn($record) => $record->transaction_value > 0,
                        'danger' => fn($record) => $record->transaction_value < 0,
                    ]),
                Tables\Columns\TextColumn::make('affiliate_rewards')
                    ->label('Comissão do afiliado')
                    ->numeric()
                    ->money('USD')
                    ->sortable()
                    ->colors([
                        'success' => fn($record) => $record->affiliate_rewards > 0,
                        'danger' => fn($record) => $record->affiliate_rewards < 0,
                    ]),
                Tables\Columns\TextColumn::make('reward_type')
                    ->label('Ação')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'win' => 'Ganhou',
                        'loss' => 'Perdeu',
                        default => 'N/A',
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'win' => 'success',
                        'loss' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('affiliate_method')
                    ->label('Método')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'rev' => 'Revenue Share',
                        'cpa' => 'CPA',
                        'sub-rev' => 'Sub-Revenue Share',
                        'sub-cpa' => 'Sub-CPA',
                        default => 'N/A',
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'rev' => 'primary',
                        'cpa' => 'success',
                        'sub-rev' => 'primary',
                        'sub-cpa' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Data/hora')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable()
            ])
            ->filters([
                SelectFilter::make('affiliate_method')
                    ->label('Métodos')
                    ->options([
                        'rev' => 'Revenue Share',
                        'cpa' => 'CPA',
                    ]),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from')
                            ->label('A partir de'),
                        DatePicker::make('created_until')
                            ->label('Até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAffiliateTransactions::route('/'),
        ];
    }
}
