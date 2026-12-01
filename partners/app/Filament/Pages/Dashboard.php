<?php

namespace App\Filament\Pages;

use App\Policies\SecurityPolicy;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;


class Dashboard extends \Filament\Pages\Dashboard
{

    protected static ?string $navigationIcon = 'heroicon-s-home';

    protected static ?string $navigationLabel = 'Painel';

    protected static ?string $title = '';

    use HasFiltersForm;

    protected static function getResourcePolicy()
    {
        return SecurityPolicy::class;
    }
    
    public function filtersForm(Form $form): Form
    {
        return $form
            ->schema([
                Section::make()
                    ->schema([

                        DatePicker::make('startDate')
                            ->label('Data Inicio'),
                        DatePicker::make('endDate')
                            ->label('Data Fim'),

                    ])
                    ->columns(2),
            ]);
    }

}
