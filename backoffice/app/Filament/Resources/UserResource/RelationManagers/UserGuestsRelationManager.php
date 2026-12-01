<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Models\Withdraw;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UserGuestsRelationManager extends RelationManager
{
    protected static string $relationship = 'invitedUsers';

    protected static ?string $title = 'Convidados';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('invitedUsers')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('invitedUsers')
            ->columns([
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->icon('heroicon-o-user')
                    ->color('info'),
                Tables\Columns\TextColumn::make('wallet')
                    ->label('Saldo real')
                    ->icon('heroicon-o-currency-dollar')
                    ->color('success')
                    ->money('USD'),
                Tables\Columns\TextColumn::make('wallet_bonus')
                    ->label('Saldo de bônus')
                    ->icon('heroicon-o-currency-dollar')
                    ->color('success')
                    ->money('USD'),
                Tables\Columns\TextColumn::make('rollover')
                    ->label('Rollover')
                    ->icon('heroicon-o-currency-dollar')
                    ->color('warning')
                    ->numeric(),
                Tables\Columns\TextColumn::make('deposit_sum')
                    ->label('Total depositado')
                    ->icon('heroicon-o-currency-dollar')
                    ->color('success')
                    ->numeric()
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_withdrawn')
                    ->label('Total sacado')
                    ->icon('heroicon-o-currency-dollar')
                    ->color('warning')
                    ->getStateUsing(function ($record) {
                        return Withdraw::where('email', $record->email)
                            ->where('status', 1)
                            ->sum('amount');
                    })
                    ->numeric()
                    ->money('USD'),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('Endereço IP')
                    ->default('N/A')
                    ->searchable()
                    ->color('warning')
                    ->badge(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastro')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable(),
                Tables\Columns\TextColumn::make('first_deposit')
                    ->label('Primeiro depósito')
                    ->color('success')
                    ->dateTime('d/m/y H:i:s'),
            ])
            ->filters([
                //
            ])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
