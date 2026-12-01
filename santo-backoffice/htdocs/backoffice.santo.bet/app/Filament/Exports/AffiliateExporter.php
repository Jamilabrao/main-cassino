<?php

namespace App\Filament\Exports;

use App\Models\Affiliate;
use App\Models\User;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class AffiliateExporter extends Exporter
{
    protected static ?string $model = User::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('email')
                ->label('E-mail'),
            ExportColumn::make('phone')
                ->label('Telefone'),
            ExportColumn::make('referRewards')
                ->label('Saldo de comissão'),
            ExportColumn::make('cpa_sum')
                ->label('Ganhos de CPA'),
            ExportColumn::make('rev_sum')
                ->label('Ganho REV'),
            ExportColumn::make('invited_total')
                ->label('Convidados'),
            ExportColumn::make('invited_deposit')
                ->label('Depositantes'),
            ExportColumn::make('invited_deposit_sum')
                ->label('Depósito trazido'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'A exportação de afiliados foi concluída e ' . number_format($export->successful_rows) . ' linha(s) exportada(s).';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' linha(s) não exportada(s).';
        }

        return $body;
    }
}
