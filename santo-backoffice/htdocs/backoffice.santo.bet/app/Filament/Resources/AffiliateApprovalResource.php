<?php

namespace App\Filament\Resources;

use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use App\Models\AffiliateApproval;
use App\Actions\ApproveAffiliateAction;
use App\Actions\RejectAffiliateAction;
use App\Filament\Resources\AffiliateApprovalResource\Pages;

class AffiliateApprovalResource extends Resource
{
    protected static ?string $model = AffiliateApproval::class;

    protected static ?string $navigationIcon = 'uni-user-check-o';

    protected static ?string $navigationLabel = 'Solicitações';

    protected static ?string $modelLabel = 'Solicitações de afiliação';

    protected static ?int $navigationSort = 11;

    protected static ?string $navigationGroup = 'Área de afiliados';

    protected static function getResourcePolicy()
    {
        return \App\Policies\AffiliateApprovalPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('status', 'pending')->count();
        return $count > 0 ? $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    protected static ?string $navigationBadgeTooltip = 'Solicitações pendentes';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('user_email')
                    ->label('E-mail')
                    ->icon('uni-user-md-o')
                    ->searchable(),
                Tables\Columns\TextColumn::make('user_ddi')
                    ->label('DDI')
                    ->badge()
                    ->color('success')
                    ->searchable(),
                Tables\Columns\TextColumn::make('user_phone')
                    ->label('Telefone')

                    ->formatStateUsing(function ($state) {
                        $phone = preg_replace('/\D/', '', $state);

                        if (strlen($phone)) {
                            return substr($phone, 0, 0) . '(' . substr($phone, 0, 2) . ') ' . substr($phone, 2, 5) . '-' . substr($phone, 7);
                        }

                        return $state;
                    })
                    ->url(fn($record) => 'https://wa.me/' . preg_replace('/[\(\)\s\+\-]/', '', $record->user_ddi . $record->user_phone))
                    ->openUrlInNewTab()
                    ->searchable(),
                Tables\Columns\TextColumn::make('user_cpf')
                    ->label('CPF')
                    ->badge()
                    ->color('success')
                    ->searchable()
                    ->formatStateUsing(function ($state) {
                        $cpf = preg_replace('/\D/', '', $state);

                        if (strlen($cpf) === 11) {
                            return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
                        }

                        return $state;
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->searchable()
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'pending'  => 'Pendente',
                        'rejected' => 'Recusado',
                        'approved' => 'Aprovado',
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'pending'  => 'warning',
                        'rejected' => 'danger',
                        'approved' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Data/hora')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Atualizado')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                ApproveAffiliateAction::make(),
                RejectAffiliateAction::make()
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAffiliateApprovals::route('/'),
        ];
    }
}
