<?php

// admin

namespace App\Filament\Resources;

use App\Filament\Resources\CodeResource\Pages;
use App\Models\Code;
use Filament\Forms;
use Filament\Forms\Form;
use Carbon\Carbon;
use Filament\Forms\Components\Section;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Table;

class CodeResource extends Resource
{
    protected static function getResourcePolicy()
    {
        return \App\Policies\CodePolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    protected static ?string $model = Code::class;

    protected static ?string $navigationIcon = 'heroicon-s-receipt-percent';

    protected static ?string $navigationLabel = 'Cupons';

    protected static ?string $modelLabel = 'Cupons';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationGroup = 'Geral';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('code')
                    ->label('Código')
                    ->required()
                    ->placeholder('Informe o código do cupom')
                    ->maxLength(255),
                Forms\Components\TextInput::make('amount')
                    ->label('Valor')
                    ->prefix('$')
                    ->required()
                    ->numeric()
                    ->default(0.00),
                Forms\Components\Hidden::make('amountactive')
                    ->default('0')
                    ->required(),
                Forms\Components\Select::make('tipobonus')
                    ->label('Tipo de bônus')
                    ->required()
                    ->options([
                        '1' => 'Saldo de bônus',
                        '2' => 'Saldo real',
                    ])
                    ->default('1'),
                Forms\Components\Hidden::make('created_date')
                    ->default(Carbon::now())
                    ->disabled()
                    ->required(),
                Forms\Components\Toggle::make('activate')
                    ->label('Ativar')
                    ->onColor('success')
                    ->inline(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateIcon('heroicon-s-receipt-percent')
            ->emptyStateHeading('Nenhum cupom')
            ->emptyStateDescription('Crie o primeiro cupom agora.')
            ->emptyStateActions([
                CreateAction::make()
                    ->modalAlignment(Alignment::Center)
                    ->modalIcon('heroicon-s-receipt-percent')
                    ->modalDescription('Crie um cupom para usar na plataforma.')
                    ->modalHeading('Criar cupom')
                    ->modalWidth('xl')
                    ->form([
                        Forms\Components\TextInput::make('code')
                            ->label('Código')
                            ->required()
                            ->placeholder('Informe o código do cupom')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('amount')
                            ->label('Valor')
                            ->prefix('$')
                            ->required()
                            ->numeric()
                            ->default(0.00),
                        Forms\Components\Hidden::make('amountactive')
                            ->default('0')
                            ->required(),
                        Forms\Components\Select::make('tipobonus')
                            ->label('Tipo de bônus')
                            ->required()
                            ->options([
                                '1' => 'Saldo de bônus',
                                '2' => 'Saldo real',
                            ])
                            ->default('1'),
                        Forms\Components\Hidden::make('created_date')
                            ->default(Carbon::now())
                            ->disabled()
                            ->required(),
                        Forms\Components\Toggle::make('activate')
                            ->label('Ativar')
                            ->default(true)
                            ->onColor('success')
                            ->inline(false),
                    ]),
            ])

            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Código')
                    ->badge()
                    ->copyable()
                    ->copyMessage('Cupom copiado')
                    ->copyMessageDuration(1500)
                    ->searchable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Valor')
                    ->numeric()
                    ->color('success')
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tipobonus')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(function ($state) {
                        return match ($state) {
                            1 => 'Saldo de bônus',
                            2 => 'Saldo real',
                            default => 'Desconhecido',
                        };
                    })
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('activate')
                    ->label('Ativo'),
                Tables\Columns\TextColumn::make('created_date')
                    ->label('Criado em')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\DeleteAction::make(),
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
            'index' => Pages\ListCodes::route('/'),
        ];
    }
}
