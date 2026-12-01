<?php

namespace App\Filament\Clusters\Settings\Resources\GameProviderResource\Pages;

use App\Filament\Clusters\Settings\Resources\GameProviderResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListGameProviders extends ListRecords
{
    protected static string $resource = GameProviderResource::class;

    protected function getHeaderActions(): array
    {
        $url = GameProviderResource::playfiversCallbackUrl();

        return [
            Actions\Action::make('copy_callback')
                ->label('Copiar URL de callback')
                ->icon('heroicon-o-clipboard')
                ->color('gray')
                ->action(function () use ($url) {
                    $this->js('window.navigator.clipboard.writeText(' . json_encode($url) . ')');

                    Notification::make()
                        ->title('URL copiada')
                        ->body($url)
                        ->success()
                        ->send();
                }),
        ];
    }
}
