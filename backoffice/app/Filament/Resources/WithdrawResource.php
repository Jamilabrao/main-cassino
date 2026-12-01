<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WithdrawResource\Pages;
use App\Filament\Resources\WithdrawResource\RelationManagers;
use Filament\Notifications\Notification;
use App\Models\Withdraw;
use App\Traits\GatewayApi;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use App\Actions\ApprovePaymentAction;
use App\Actions\DenyPaymentAction;
use Filament\Support\Enums\MaxWidth;

class WithdrawResource extends Resource
{

    use GatewayApi;

    protected static ?string $model = Withdraw::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Saques';

    protected static ?string $modelLabel = 'Saques';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationGroup = 'Financeiro';

    protected static function getResourcePolicy()
    {
        return \App\Policies\WithdrawPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('status', 16)->count();
        return $count > 0 ? $count : null;
    }
    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
    protected static ?string $navigationBadgeTooltip = 'Quantidade de saques pendentes';

    public static function form(Form $form): Form
    {
        return $form
            ->heading('Saques')
            ->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'DESC')
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('user.email')
                    ->label('E-mail')
                    ->icon('heroicon-o-user')
                    ->url(fn($record) => $record->user ? url("admin/users/{$record->user->id}/edit") : '#')
                    ->searchable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Valor')
                    ->numeric()
                    ->money('USD')
                    ->sortable()
                    ->color(function ($record) {
                        switch ($record->status) {
                            case '16':
                                return 'warning';
                            case '420':
                                return 'danger';
                            case '1':
                                return 'success';
                            default:
                                return 'gray';
                        }
                    }),
                Tables\Columns\TextColumn::make('pix')
                    ->label('Chave Pix')
                    ->placeholder('Sem Chave Pix')
                    ->icon('heroicon-o-key')
                    ->searchable(),
                Tables\Columns\TextColumn::make('transactionId')
                    ->label('ID')
                    ->icon('uni-transaction-o')
                    ->placeholder('N/A')
                    ->badge()
                    ->copyable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->icon(fn(string $state): string => match ($state) {
                        '16' => 'heroicon-o-clock',
                        '420' => 'heroicon-o-x-circle',
                        '1' => 'heroicon-o-check-circle',
                    })
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        '16' => 'Pendente',
                        '420' => 'Recusado',
                        '1' => 'Pago',
                    })
                    ->color(fn(string $state): string => match ($state) {
                        '16' => 'warning',
                        '420' => 'danger',
                        '1' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('date')
                    ->label('Data/hora')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Descrição')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('Sem descrição'),
            ])
            ->filters([
                //
            ])
            ->actions([
                ApprovePaymentAction::make(),
                DenyPaymentAction::make()
            ])
            ->bulkActions([]);
    }

    public static function getEloquentQuery(): Builder
    {
        return static::getModel()::query()->whereHas('user', function (Builder $query) {
            $query->whereNull('deleted_at');
        });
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
            'index' => Pages\ListWithdraws::route('/'),
        ];
    }
}
