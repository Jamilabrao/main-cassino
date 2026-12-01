<?php

namespace App\Filament\Resources\GamesApiResource\Pages;

use App\Filament\Resources\GamesApiResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGamesApi extends EditRecord
{
    protected static string $resource = GamesApiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\DeleteAction::make(),
        ];
    }
}
