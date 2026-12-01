<?php

namespace App\Filament\Resources\GamesHistoryResource\Pages;

use App\Filament\Resources\GamesHistoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListGamesHistories extends ListRecords
{
    protected static string $resource = GamesHistoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
        ];
    }
}
