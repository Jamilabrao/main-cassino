<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Adapters\ImagekitAdapter;
use ImageKit\ImageKit;
use League\Flysystem\Filesystem;
use Illuminate\Support\Facades\Storage;

class ImagekitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Storage::extend('imagekit', function ($app, $config) {
            $imageKit = new ImageKit(
                $config['public_key'],
                $config['private_key'],
                $config['endpoint_url']
            );

            $adapter = new ImagekitAdapter($imageKit);

            return new Filesystem($adapter);
        });
    }

    public function register(): void
    {
        //
    }
}
