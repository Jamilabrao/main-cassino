<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RegisterResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use App\Policies\SecurityPolicy;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;

class RegisterResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'uni-user-arrows';

    protected static ?string $navigationLabel = 'Registros';

    protected static ?string $modelLabel = 'Registros';

    protected static ?int $navigationSort = 2;


    protected static function getResourcePolicy()
    {
        return SecurityPolicy::class;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->where('inviter', auth()->user()->email);
            })
            ->columns([
                Tables\Columns\TextColumn::make('id')
                ->label('ID')
                ->badge(),
              
                Tables\Columns\TextColumn::make('name')
                ->label('Nome'),
        
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Data')
                    ->dateTime('H:i:s d/m/y')
                    ->sortable()
            ])->defaultSort('created_at','DESC')
            ->filters([

                
            ])
            ->actions([
                
            ])
            ->bulkActions([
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
            'index' => Pages\ListUsers::route('/'),
        ];
    }

  
}
