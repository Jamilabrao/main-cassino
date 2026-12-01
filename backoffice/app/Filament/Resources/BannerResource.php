<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages;
use App\Filament\Resources\BannerResource\RelationManagers;
use App\Models\Banner;
use Filament\Forms;
use Filament\Tables\Grouping\Group;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\FileUpload;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;

class BannerResource extends Resource
{
    protected static function getResourcePolicy()
    {
        return \App\Policies\BannerPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['SuperAdmin', 'Dev']);
    }

    protected static ?string $model = Banner::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationLabel = 'Banners';

    protected static ?string $modelLabel = 'Banners';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationGroup = 'Personalização';

    public static function form(Form $form): Form
    {

        $nextOrderValue = Banner::max('order_value') + 1;

        return $form
            ->schema([
                Forms\Components\TextInput::make('action')
                    ->label('Redirecionamento')
                    ->maxLength(1024),
                Forms\Components\Select::make('type')
                    ->label('Tipo')
                    ->required()
                    ->options([
                        'carousel' => 'Carrossel',
                        'desktop_action_btns' => 'Recommended (Desktop)',
                        'mobile_action_btns' => 'Recommended
                        (Mobile)',
                    ]),
                Forms\Components\FileUpload::make('image')
                    ->label('Imagem')
                    ->disk('imagekit')
                    ->directory('images')
                    ->visibility('public')
                    ->preserveFilenames()
                    ->image()
                    ->helperText('Carrossel (1900x900) | Recomendados (Desktop 700x200 | Mobile 250x330)')
                    ->required(),
                Forms\Components\Hidden::make('order_value')
                    ->required()
                    ->default($nextOrderValue),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('order_value')
            ->reorderRecordsTriggerAction(
                fn(Action $action, bool $isReordering) => $action
                    ->button()
                    ->label($isReordering ? 'Concluir' : 'Alterar ordem'),
            )
            ->groups([
                Group::make('type')
                    ->label('Provedor')
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(function ($record) {
                        return match ($record->type) {
                            'carousel' => 'Carrossel',
                            'desktop_action_btns' => 'Recommended (Desktop)',
                            'mobile_action_btns' => 'Recommended (Mobile)',
                            default => 'N/A',
                        };
                    }),
            ])
            ->groupingSettingsHidden()
            ->defaultGroup('type')
            ->columns([
                Split::make([
                    Tables\Columns\ImageColumn::make('image')
                        ->label('Imagem')
                        ->extraImgAttributes([
                            'class' => 'rounded-lg'
                        ]),
                    Tables\Columns\TextColumn::make('type')
                        ->label('Tipo')
                        ->formatStateUsing(function ($state) {
                            return match ($state) {
                                'carousel' => 'Carrossel',
                                'desktop_action_btns' => 'Recommended (Desktop)',
                                'mobile_action_btns' => 'Recommended
                                (Mobile)',
                                default => 'N/A',
                            };
                        }),
                    Tables\Columns\TextColumn::make('action')
                        ->label('Redirecionamento')
                        ->icon('heroicon-m-globe-europe-africa')
                        ->badge()
                        ->alignEnd()
                        ->url(function ($record) {
                            return $record->action;
                        })
                        ->openUrlInNewTab(),
                ]),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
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
            'index' => Pages\ListBanners::route('/'),
            'create' => Pages\CreateBanner::route('/create'),
        ];
    }
}
