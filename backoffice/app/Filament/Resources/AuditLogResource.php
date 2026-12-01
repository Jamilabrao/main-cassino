<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages;
use App\Filament\Resources\AuditLogResource\RelationManagers;
use App\Models\AuditLog;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationLabel = 'Auditoria';

    protected static ?string $modelLabel = 'Registro de auditoria';

    protected static ?string $navigationIcon = 'uni-book-open-o';

    protected static ?string $navigationGroup = 'Geral';

    protected static ?int $navigationSort = 10;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    protected static function getResourcePolicy()
    {
        return \App\Policies\CodePolicy::class;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->where('type', 'admin');
            })
            ->columns([

                TextColumn::make('user_email')
                    ->label('Autor')
                    ->badge()
                    ->color('success'),
                TextColumn::make('user_modified')
                    ->badge()
                    ->color('info')
                    ->label('Usuário alterado'),

                TextColumn::make('message')
                    ->label('Ação'),
                TextColumn::make('created_at')
                    ->label('Data/hora')
                    ->badge()
                    ->icon('uni-hourglass-o')
                    ->dateTime('H:i:s d/m/Y '),
            ])
            ->filters([
                //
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
            'index' => Pages\ListAuditLogs::route('/'),
        ];
    }
}
