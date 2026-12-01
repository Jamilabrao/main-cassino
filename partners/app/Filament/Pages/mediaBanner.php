<?php

namespace App\Filament\Pages;

use App\Policies\SecurityPolicy;
use Filament\Pages\Page;

class mediaBanner extends Page
{
    protected static ?string $navigationIcon = 'uni-images-o';

    protected static string $view = 'filament.pages.media-banner';

    protected static ?string $navigationLabel = 'Mídias/Banners';

    protected static ?string $title = 'Mídias e Banners';

    protected static ?int $navigationSort = 1;

    protected static function getResourcePolicy()
    {
        return SecurityPolicy::class;
    }
}
