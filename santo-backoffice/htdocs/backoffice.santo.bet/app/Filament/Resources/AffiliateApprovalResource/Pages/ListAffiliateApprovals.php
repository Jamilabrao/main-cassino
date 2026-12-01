<?php

namespace App\Filament\Resources\AffiliateApprovalResource\Pages;

use App\Filament\Resources\AffiliateApprovalResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAffiliateApprovals extends ListRecords
{
    protected static string $resource = AffiliateApprovalResource::class;

    protected function getHeaderActions(): array
    {
        return [
        ];
    }
}
