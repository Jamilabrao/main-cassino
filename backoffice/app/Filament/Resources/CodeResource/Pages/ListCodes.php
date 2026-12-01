<?php

namespace App\Filament\Resources\CodeResource\Pages;

use App\Filament\Resources\CodeResource;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Alignment;

class ListCodes extends ListRecords
{
    protected static string $resource = CodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->modalAlignment(Alignment::Center)
                ->modalIcon('heroicon-s-receipt-percent')
                ->modalDescription('Crie um cupom para usar na plataforma.')
                ->modalHeading('Criar cupom')
                ->modalWidth('xl')
                ->form([
                    TextInput::make('code')
                        ->label('Código')
                        ->required()
                        ->placeholder('Informe o código do cupom')
                        ->maxLength(255),
                    TextInput::make('amount')
                        ->label('Valor')
                        ->prefix('$')
                        ->required()
                        ->numeric()
                        ->default(0.00),
                    Hidden::make('amountactive')
                        ->default('0')
                        ->required(),
                    Select::make('tipobonus')
                        ->label('Tipo de bônus')
                        ->required()
                        ->options([
                            '1' => 'Saldo de bônus',
                            '2' => 'Saldo real',
                        ])
                        ->default('1'),
                    Hidden::make('created_date')
                        ->default(Carbon::now())
                        ->disabled()
                        ->required(),
                    Toggle::make('activate')
                        ->label('Ativar')
                        ->default(true)
                        ->onColor('success')
                        ->inline(false),
                ]),
        ];
    }
}
