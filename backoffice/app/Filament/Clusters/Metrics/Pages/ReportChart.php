<?php

namespace App\Filament\Clusters\Metrics\Pages;

use App\Filament\Clusters\Metrics;
use Filament\Pages\Page;
use App\Livewire\BetChart;
use App\Livewire\DepPagosSemChart;
use App\Livewire\FinancialChart;
use App\Livewire\MetricsStatsOne;
use App\Livewire\MetricsStatsThree;
use App\Livewire\MetricsStatsTwo;
use App\Livewire\SaquesSemChart;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;

class ReportChart extends Page
{
    use HasFiltersAction;

    protected static ?string $cluster = Metrics::class;

    protected static string $view = 'filament.clusters.metrics.pages.report-chart';

    protected static ?string $navigationIcon = 'uni-chart-line-o';

    protected static ?string $navigationLabel = 'Relatório';

    protected static ?string $title = 'Relatório';

    protected static ?string $navigationGroup = 'Gráficos';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    protected function getHeaderWidgets(): array
    {
        return [
            MetricsStatsOne::class,
            MetricsStatsTwo::class,
            MetricsStatsThree::class,
            FinancialChart::class,
            SaquesSemChart::class,
            BetChart::class,
            DepPagosSemChart::class
        ];
    }
}
