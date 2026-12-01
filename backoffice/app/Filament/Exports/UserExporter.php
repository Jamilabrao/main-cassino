<?php

namespace App\Filament\Exports;

use App\Models\User;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class UserExporter extends Exporter
{
    protected static ?string $model = User::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('email')
                ->label('E-mail'),
            ExportColumn::make('cpf')
                ->label('CPF/CNPJ'),
            ExportColumn::make('ddi')
                ->label('DDI do telefone'),
            ExportColumn::make('phone')
                ->label('Telefone'),
            ExportColumn::make('wallet')
                ->label('balance'),
            ExportColumn::make('wallet_bonus')
                ->label('Saldo de bônus'),
            ExportColumn::make('deposit_sum')
                ->label('Total depositado'),
            ExportColumn::make('ip_address')
                ->label('Endereço IP'),
            ExportColumn::make('created_at')
                ->label('Data de cadastro'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'A exportação de usuários foi concluída e ' . number_format($export->successful_rows) . ' linha(s) exportada(s).';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' linha(s) não exportada(s).';
        }

        return $body;
    }
}
