<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

class Metrics extends Cluster
{
    protected static ?string $navigationIcon = 'uni-chart-line-o';

    protected static ?string $navigationLabel = 'Métricas';

    protected static ?string $title = 'Métricas';

    protected static ?int $navigationSort = 2;
}
