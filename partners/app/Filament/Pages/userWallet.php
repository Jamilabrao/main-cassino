<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Models\WithdrawAffiliate;
use App\Policies\SecurityPolicy;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Log;

class userWallet extends Page implements HasForms, HasTable, HasActions
{

    protected static ?string $navigationIcon = 'uni-wallet-o';

    protected static string $view = 'filament.pages.user-wallet';

    protected static ?string $navigationLabel = 'Carteira';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = '';

    protected static function getResourcePolicy()
    {
        return SecurityPolicy::class;
    }

    public ?array $data = [];
    public User $user;

    public function mount(): void
    {
        $this->user = auth()->user();
        $this->form->fill($this->user->toArray());
    }

    use InteractsWithTable;
    use InteractsWithForms;
    use InteractsWithActions;

    public function table(Table $table): Table
    {
        return $table
            ->query(WithdrawAffiliate::where('email', auth()->user()->email))
            ->columns([

                TextColumn::make('created_at')
                ->label('Data/Horário')
                ->dateTime('d/m/s H:i:s')
                ->sortable(),

                TextColumn::make('pix')
                ->label('Chave PIX')
                ->placeholder('Sem Chave Pix')
                ->icon('heroicon-o-key')
                ->searchable(),

                TextColumn::make('amount')
                ->label('Valor')
                ->numeric()
                ->money('BRL')
                ->sortable()
                ->color(function ($record) {
                    switch ($record->status) {
                        case '16':
                            return 'warning';
                        case '420':
                            return 'danger';
                        case '1':
                            return 'success';
                        default:
                            return 'gray';
                    }
                }),

                TextColumn::make('description')
                ->label('Descrição')
                ->placeholder('Sem descrição')
                ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status')
                ->label('Status')
                ->badge()
                ->icon(fn (string $state): string => match ($state) {
                    '16' => 'heroicon-o-clock',
                    '420' => 'heroicon-o-x-circle',
                    '1' => 'heroicon-o-check-circle',
                })
                ->formatStateUsing(fn (string $state): string => match ($state) {
                    '16' => 'Pendente',
                    '420' => 'Rejeitado',
                    '1' => 'Pago',
                })
                ->color(fn (string $state): string => match ($state) {
                    '16' => 'warning',
                    '420' => 'danger',
                    '1' => 'success',
                    default => 'gray',
                }),

            ])
            ->filters([
                // ...
            ]);

    }
}
