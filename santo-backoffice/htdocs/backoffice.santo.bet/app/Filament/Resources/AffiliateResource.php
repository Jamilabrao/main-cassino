<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AffiliateResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Actions\ViewAffiliateAction;
use App\Filament\Exports\AffiliateExporter;
use App\Filament\Exports\UserExporter;
use Filament\Actions\Exports\Models\Export;
use Filament\Tables\Actions\ExportAction;
use Filament\Tables\Actions\ExportBulkAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AffiliateResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'uni-user-arrows-o';

    protected static ?string $navigationLabel = 'Afiliados';

    protected static ?string $modelLabel = 'Afiliados';

    protected static ?int $navigationSort = 8;

    protected static ?string $navigationGroup = 'Área de afiliados';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->where('affiliate', true);
            })
            ->columns([
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->badge()
                    ->url(fn($record) => url("admin/users/{$record->id}/edit"))
                    ->openUrlInNewTab()
                    ->searchable(),
                Tables\Columns\TextColumn::make('referRewards')
                    ->colors([
                        'success' => fn($record) => $record->referRewards > 0,
                        'danger' => fn($record) => $record->referRewards < 0,
                    ])
                    ->label('Saldo de comissão')
                    ->numeric()
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('cpa_sum')
                    ->label('Ganhos de CPA')
                    ->colors([
                        'success' => fn($record) => $record->referRewards > 0,
                        'danger' => fn($record) => $record->referRewards < 0,
                    ])
                    ->numeric()
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('rev_sum')
                    ->label('Ganho REV')
                    ->colors([
                        'success' => fn($record) => $record->referRewards > 0,
                        'danger' => fn($record) => $record->referRewards < 0,
                    ])
                    ->numeric()
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('invited_total')
                    ->label('Convidados')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('invited_deposit')
                    ->label('Depositantes')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('invited_deposit_sum')
                    ->label('Depósito trazido')
                    ->colors([
                        'success' => fn($record) => $record->referRewards > 0,
                        'danger' => fn($record) => $record->referRewards < 0,
                    ])
                    ->numeric()
                    ->money('USD')
                    ->sortable(),
            ])
            ->filters([])
            ->headerActions([
                ExportAction::make()
                    ->exporter(AffiliateExporter::class)
                    ->fileName(fn(Export $export): string => "affiliates-{$export->getKey()}.csv")
            ])
            ->actions([
                ViewAffiliateAction::make()
            ])
            ->bulkActions([
                ExportBulkAction::make()
                    ->exporter(AffiliateExporter::class)
                    ->fileName(fn(Export $export): string => "afiliados-{$export->getKey()}.csv")
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAffiliates::route('/'),
        ];
    }
}
