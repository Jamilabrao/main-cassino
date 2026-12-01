<?php

namespace App\Filament\Clusters\Settings\Resources\GatewayResource\Pages;

use App\Filament\Clusters\Settings\Resources\GatewayResource;
use Filament\Resources\Pages\ListRecords;

class ListGateways extends ListRecords
{
    protected static string $resource = GatewayResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
