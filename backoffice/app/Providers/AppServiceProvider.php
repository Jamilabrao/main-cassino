<?php

namespace App\Providers;

use Filament\Tables\Actions\Action;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use ImageKit\ImageKit;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\Config;
use League\Flysystem\UnableToWriteFile;
use TaffoVelikoff\ImageKitAdapter\ImageKitAdapter;
use Illuminate\Support\Facades\Storage;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app()->setLocale('pt_BR');
        \Carbon\Carbon::setLocale('pt_BR');

        Schema::defaultStringLength(191);

        Table::configureUsing(function (Table $table): void {
            $table
                ->filtersTriggerAction(
                    fn(Action $action) => $action
                        ->button()
                        ->outlined()
                        ->color('primary')
                        ->extraAttributes([
                            'class' => 'mx-auto my-8',
                        ])
                        ->label('Filtros'),
                );
        });
    }
}
