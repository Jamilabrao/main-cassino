<?php

namespace App\Filament\Clusters\Settings\Resources\GatewayResource\Pages;

use App\Filament\Clusters\Settings\Resources\GatewayResource;
use Filament\Resources\Pages\EditRecord;

class EditGateway extends EditRecord
{
    protected static string $resource = GatewayResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Gateway atualizado';
    }

    protected function beforeSave(): void
    {
        if (!\App\Services\TwoFactorGuard::authorize($this->data['two_factor_code'] ?? null)) {
            $this->halt();
        }
    }
}
