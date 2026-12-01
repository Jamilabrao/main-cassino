<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WithdrawAffiliateResource\Pages;
use App\Models\WithdrawAffiliate;
use App\Traits\GatewayApi;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Actions\ApprovePaymentAction;
use App\Actions\DenyAffiliatePayment;

class WithdrawAffiliateResource extends Resource
{

    use GatewayApi;

    protected static ?string $model = WithdrawAffiliate::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Saques';

    protected static ?string $modelLabel = 'Saques de afiliados';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationGroup = 'Área de afiliados';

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
            ->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->icon('heroicon-m-envelope')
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
                    ->placeholder('Sem chave Pix')
                    ->icon('heroicon-o-key')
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
                Tables\Columns\TextColumn::make('description')
                    ->label('Descrição')
                    ->placeholder('Sem descrição')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Data/hora')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                ApprovePaymentAction::make(),
                DenyAffiliatePayment::make()
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWithdrawAffiliates::route('/'),
        ];
    }
}
