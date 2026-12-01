<?php

// admin

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentHistoryResource\Pages;
use App\Filament\Resources\PaymentHistoryResource\RelationManagers;
use App\Models\PaymentHistory;
use Filament\Forms;
use App\Traits\GatewayApi;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;

class PaymentHistoryResource extends Resource
{
    protected static function getResourcePolicy()
    {
        return \App\Policies\PaymentHistoryPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    protected static ?string $model = PaymentHistory::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Depósitos';

    protected static ?string $modelLabel = 'Depósitos';

    protected static ?int $navigationSort = 3;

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

                Tables\Columns\TextColumn::make('user')
                    ->label('E-mail')
                    ->icon('heroicon-o-user')
                    ->searchable(),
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
                Tables\Columns\TextColumn::make('offer_state')
                    ->label('Status')
                    ->badge()
                    ->icon(fn(string $state): string => match ($state) {
                        'pending' => 'heroicon-o-clock',
                        'paid' => 'heroicon-o-check-circle',
                        default => 'heroicon-o-question-mark-circle',
                    })
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'pending' => 'Pendente',
                        'paid' => 'Pago',
                        default => 'Desconhecido',
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'pending' => 'warning',
                        'paid' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('credited')
                    ->label('Creditado')
                    ->color(function ($record) {
                        switch ($record->offer_state) {
                            case 'pending':
                                return 'warning';
                            case 'paid':
                                return 'success';
                            default:
                                return 'gray';
                        }
                    })
                    ->money('USD'),
                Tables\Columns\TextColumn::make('offer_id')
                    ->badge()
                    ->copyable()
                    ->icon('uni-transaction-o')
                    ->placeholder('N/A')
                    ->label('ID')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Data/hora')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable(),
                Tables\Columns\IconColumn::make('bonus')
                    ->boolean(),
                Tables\Columns\IconColumn::make('rollover')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('offer_state')
                    ->options([
                        'paid' => 'Pago',
                        'pending' => 'Pendente',
                    ])
                    ->label('Filtrar por status'),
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
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentHistories::route('/'),
        ];
    }
}
