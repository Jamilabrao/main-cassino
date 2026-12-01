<?php

namespace App\Filament\Resources\RegisterResource\Pages;

use App\Filament\Resources\RegisterResource;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = RegisterResource::class;

    protected ?string $subheading = 'Usuários que usaram seu código';

    protected function getHeaderActions(): array
    {
        return [
           
        ];
    }
}
