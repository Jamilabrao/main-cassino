<?php

// dev ( por enquanto )

namespace App\Filament\Resources;

use App\Filament\Resources\GamesApiResource\Pages;
use App\Filament\Resources\GamesApiResource\RelationManagers;
use App\Models\GamesApi;
use App\Models\Gateway;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;

class GamesApiResource extends Resource
{
    protected static function getResourcePolicy()
    {
        return \App\Policies\GamesApiPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    protected static ?string $model = GamesApi::class;

    protected static ?string $navigationIcon = 'heroicon-s-puzzle-piece';

    protected static ?string $navigationLabel = 'Jogos';

    protected static ?string $slug = 'games';

    protected static ?string $modelLabel = 'Jogos';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationGroup = 'Geral';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('order_value', 'asc')
            ->groups([
                Group::make('provider_name')
                    ->label('Provedor')
            ])
            ->groupingSettingsHidden()
            ->defaultGroup('provider_name')
            ->columns([
                Split::make([
                    Tables\Columns\ImageColumn::make('image')
                        ->width(70)
                        ->height(70)
                        ->label('Capa do jogo')
                        ->grow(false)
                        ->extraImgAttributes([
                            'class' => 'rounded-lg'
                        ]),
                    Stack::make([
                        Tables\Columns\TextColumn::make('name')
                            ->label('Jogo')
                            ->weight(FontWeight::Bold)
                            ->searchable(),
                        Tables\Columns\TextColumn::make('provider_name')
                            ->label('Provedor')
                            ->icon('uni-play-circle-o')
                            ->badge()
                            ->searchable(),
                    ]),
                    Tables\Columns\TextInputColumn::make('order_value')
                        ->label('Ordem')
                        ->rules(['required', 'numeric'])
                        ->type('number')
                        ->tooltip('Ordem de exibição do jogo')
                        ->extraAttributes([
                            'style' => 'max-width: 105px;'
                        ])
                        ->sortable(),
                    Tables\Columns\ToggleColumn::make('status')
                        ->label('Ativo')
                        ->tooltip('Enable/Disable game')
                ]),
            ])
            ->filters([
                SelectFilter::make('provider_name')
                    ->label('Provedor')
                    ->options([
                        'Pragmatic Play' => 'Pragmatic Play',
                        'Ezugi' => 'Ezugi',
                        'PG Soft' => 'PG Soft',
                        'HYPETECH' => 'HypeTech',
                        'Iconix' => 'Iconix',
                        'Evolution' => 'Evolution',
                        'Spribe' => 'Spribe',

                    ]),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        '0' => 'Inativo',
                        '1' => 'Ativo',
                    ])
            ])
            ->actions([
                // Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListGamesApis::route('/'),
        ];
    }
}
