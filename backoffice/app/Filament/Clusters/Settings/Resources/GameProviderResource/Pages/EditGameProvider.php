<?php

namespace App\Filament\Clusters\Settings\Resources\GameProviderResource\Pages;

use App\Filament\Clusters\Settings\Resources\GameProviderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGameProvider extends EditRecord
{
    protected static string $resource = GameProviderResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function beforeSave(): void
    {
        if (!\App\Services\TwoFactorGuard::authorize($this->data['two_factor_code'] ?? null)) {
            $this->halt();
        }
    }
}
