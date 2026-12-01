<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use App\Actions\ApprovePaymentAction;
use App\Actions\DenyPaymentAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UserWithdrawsRelationManager extends RelationManager
{
    protected static string $relationship = 'userWithdraws';

    protected static ?string $title = 'Saques';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('withdrawsUser')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('withdrawsUser')
            ->defaultSort('date', 'DESC')
            ->columns([
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->icon('heroicon-m-envelope'),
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
                Tables\Columns\TextColumn::make('date')
                    ->label('Data/hora')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Descrição')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable()
                    ->placeholder('Sem descrição'),
            ])
            ->filters([])
            ->headerActions([])
            ->actions([
                ApprovePaymentAction::make(),
                DenyPaymentAction::make()
            ])
            ->bulkActions([]);
    }
}
