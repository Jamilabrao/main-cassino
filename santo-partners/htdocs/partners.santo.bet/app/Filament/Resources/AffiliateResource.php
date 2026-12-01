<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AffiliateResource\Pages;
use App\Models\User;
use App\Policies\SecurityPolicy;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AffiliateResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'uni-user-arrows';

    protected static ?string $navigationLabel = 'Sub-Afiliados';

    protected static ?string $modelLabel = 'Sub-Afiliados';

    protected static ?int $navigationSort = 2;


    protected static function getResourcePolicy()
    {
        return SecurityPolicy::class;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {

                $invited_users = DB::table('users')->where('inviter', auth()->user()->email)->get();

                $valided_emails = $invited_users->filter(function ($user) {
                    $hasInvited = DB::table('users')->where('inviter', $user->email)->exists();
                    return $hasInvited;
                })->pluck('email');

                $query->whereIn('email', $valided_emails);
            })
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->badge(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nome'),

                Tables\Columns\TextColumn::make('referRewards')
                    ->colors([
                        'success' => fn($record) => $record->referRewards > 0,
                        'danger' => fn($record) => $record->referRewards < 0,
                    ])
                    ->label('Saldo Comissão')
                    ->numeric()
                    ->money('BRL')
                    ->sortable(),
                Tables\Columns\TextColumn::make('cpa_sum')
                    ->label('Ganho CPA')
                    ->colors([
                        'success' => fn($record) => $record->referRewards > 0,
                        'danger' => fn($record) => $record->referRewards < 0,
                    ])
                    ->numeric()
                    ->money('BRL')
                    ->sortable(),
                Tables\Columns\TextColumn::make('rev_sum')
                    ->label('Ganho REV')
                    ->colors([
                        'success' => fn($record) => $record->referRewards > 0,
                        'danger' => fn($record) => $record->referRewards < 0,
                    ])
                    ->numeric()
                    ->money('BRL')
                    ->sortable(),
                Tables\Columns\TextColumn::make('invited_total')
                    ->label('Convidados')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('invited_deposit')
                    ->label('Depositantes')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('invited_deposit_sum')
                    ->label('Depósito Trago')
                    ->colors([
                        'success' => fn($record) => $record->referRewards > 0,
                        'danger' => fn($record) => $record->referRewards < 0,
                    ])
                    ->numeric()
                    ->money('BRL')
                    ->sortable(),
            ])->defaultSort('created_at', 'DESC')
            ->filters([])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAffiliates::route('/'),
        ];
    }
}
