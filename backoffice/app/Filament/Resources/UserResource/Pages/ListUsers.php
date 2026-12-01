<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Filament\Resources\UserResource\Widgets\UsersStatsWidget;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            UsersStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Todos'),
            'affiliate' => Tab::make('Afiliados')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('affiliate', 1)),
            'demo' => Tab::make('Demo')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('user_demo', 1)),
            'admin' => Tab::make('Admin')
                ->modifyQueryUsing(function (Builder $query) {
                    $query->whereHas('roles', function ($query) {
                        $query->whereIn('name', ['Admin', 'SuperAdmin', 'Dev']);
                    });
                }),
        ];
    }
}
