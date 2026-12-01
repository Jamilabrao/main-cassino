<?php

namespace App\Filament\Resources;

use App\Filament\Exports\UserExporter;
use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use App\Models\UserAdmin;
use App\Models\UserResource as ModelsUserResource;
use Filament\Tables\Actions\ExportAction;
use Filament\Actions\Exports\Models\Export;
use Filament\Forms;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Tabs;
use Filament\Tables\Filters\Filter;
use Filament\Support\Enums\ActionSize;
use Filament\Support\Enums\Alignment;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Tables\Actions\ExportBulkAction;

class UserResource extends Resource
{
    protected static ?string $model = UserAdmin::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Usuários';

    protected static ?string $modelLabel = 'Usuários';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationGroup = 'Geral';

    protected static ?string $recordTitleAttribute = 'email';

    public static function getGloballySearchableAttributes(): array
    {
        return ['email'];
    }

    protected static function getResourcePolicy()
    {
        return \App\Policies\UserPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev', 'Support']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                Forms\Components\Section::make('Informações pessoais')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nome')
                            ->prefixIcon('heroicon-o-identification')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('address')
                            ->label('Endereço')
                            ->prefixIcon('heroicon-m-envelope')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('birth_date')
                            ->label('Nascimento')
                            ->prefixIcon('heroicon-o-identification')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('E-mail')
                            ->prefixIcon('heroicon-m-envelope')
                            ->disabled()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Telefone')
                            ->prefixIcon('heroicon-o-phone')
                            ->tel()
                            ->mask('(99) 99999-9999')
                            ->maxLength(255)
                            ->hintAction(
                                Forms\Components\Actions\Action::make('contact')
                                    ->label('Fale conosco')
                                    ->hiddenLabel(false)
                                    ->icon('si-whatsapp')
                                    ->color('primary')
                                    ->size('sm')
                                    ->url(fn($record) => 'https://wa.me/' . preg_replace('/[\(\)\s\+\-]/', '', $record->ddi . $record->phone))
                                    ->openUrlInNewTab()
                            ),
                        Forms\Components\TextInput::make('cpf')
                            ->label('CPF')
                            ->prefixIcon('heroicon-o-identification')
                            ->numeric()
                            ->maxLength(14),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações')
                            ->rows(5)
                            ->columnSpanFull()
                            ->maxLength(500),
                        Forms\Components\TextInput::make('inviter')
                            ->label('Convidado por')
                            ->hintIcon(
                                'heroicon-m-question-mark-circle',
                                tooltip: 'Quando preenchido, este usuário passa a ser subafiliado do e-mail informado.'
                            )
                            ->hintColor('success')
                            ->prefixIcon('heroicon-m-envelope')
                            ->readOnly(fn($state) => !empty($state))
                            ->maxLength(64)
                    ]),

                Forms\Components\Section::make('Acesso ao painel')
                    ->description('Quem recebe uma função entra no painel com o mesmo e-mail e a mesma senha do site.')
                    ->visible(fn () => auth()->user()?->hasAnyRole(['SuperAdmin', 'Dev']))
                    ->schema([
                        Forms\Components\Select::make('panel_role')
                            ->label('Função da equipe')
                            ->native(false)
                            ->dehydrated(false)
                            ->options(function ($record) {
                                $options = [
                                    'none' => 'Sem acesso ao painel',
                                    'Support' => 'Suporte',
                                    'Admin' => 'Admin (equipe)',
                                    'SuperAdmin' => 'SuperAdmin',
                                ];

                                if (auth()->user()?->hasRole('Dev') || ($record && static::highestPanelRole($record) === 'Dev')) {
                                    $options['Dev'] = 'Dev (acesso total)';
                                }

                                return $options;
                            })
                            ->disabled(function ($record) {
                                return $record
                                    && static::highestPanelRole($record) === 'Dev'
                                    && !auth()->user()?->hasRole('Dev');
                            })
                            ->helperText('Admin opera usuários, depósitos, saques e configurações. SuperAdmin também altera gateways e provedores. Dev tem acesso total.')
                            ->required(),
                    ]),

                Tabs::make('Tabs')
                    ->tabs([
                        Tabs\Tab::make('Gerenciar afiliado')
                            ->icon('heroicon-c-user-group')
                            ->schema([
                                // Forms\Components\TextInput::make('referRewards')
                                //     ->label('Saldo Afiliado')
                                //     ->disabled()
                                //     ->prefix('$')
                                //     ->numeric()
                                //     ->default(0.00),
                                Forms\Components\TextInput::make('referPercent')
                                    ->label('Percentual REV')
                                    ->prefix('%')
                                    ->required()
                                    ->numeric()
                                    ->default(20)
                                    ->helperText('Percentual recebido sobre a perda do usuário'),
                                Forms\Components\TextInput::make('value_cpa')
                                    ->label('Comissão CPA')
                                    ->prefix('$')
                                    ->required()
                                    ->numeric()
                                    ->default(5)
                                    ->helperText('Valor que o afiliado recebe ao trazer um usuário que deposita pelo menos o valor base'),
                                Forms\Components\TextInput::make('baseline')
                                    ->label('Valor base')
                                    ->required()
                                    ->prefix('$')
                                    ->numeric()
                                    ->default(0.00)
                                    ->helperText('Valor mínimo que os indicados precisam depositar para o afiliado receber a comissão de CPA'),
                                Forms\Components\TextInput::make('subPercent')
                                    ->prefix('%')
                                    ->label('Comissão de subafiliado')
                                    ->required()
                                    ->minValue(0)
                                    ->maxValue(150)
                                    ->helperText('Percentual que o afiliado recebe com base no ganho ou na perda do subafiliado.')
                                    ->numeric()
                            ])->columns(2),
                        Tabs\Tab::make('Outros')
                            ->icon('heroicon-s-bars-4')
                            ->schema([
                                Forms\Components\TextInput::make('code')
                                    ->label('Código de afiliado')
                                    ->disabled()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('referFake')
                                    ->prefix('%')
                                    ->label('Revenue share simulado')
                                    ->default(0)
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->helperText('Este valor será somado ao revenue share real.')
                                    ->numeric(),
                                Forms\Components\TextInput::make('cpa_chance')
                                    ->prefix('%')
                                    ->label('Chance de CPA')
                                    ->default(100)
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->helperText('Chance de o afiliado ser comissionado. Para comissionar sempre, defina 100.'),
                                Forms\Components\TextInput::make('rollover')
                                    ->required()
                                    ->prefix('$')
                                    ->numeric()
                                    ->default(0.00)
                                    ->helperText('Valor que o jogador precisa apostar antes de sacar os bônus ou os ganhos gerados por eles.'),
                            ])->columns(2),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {

        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->whereNull('deleted_at')->with('panelRoles');
            })
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->searchable(),
                Tables\Columns\TextColumn::make('panel_access')
                    ->label('Painel')
                    ->badge()
                    ->getStateUsing(fn ($record) => static::panelRoleLabel(static::highestPanelRole($record)))
                    ->color(fn (?string $state) => match ($state) {
                        'Suporte' => 'gray',
                        'Admin' => 'info',
                        'SuperAdmin' => 'warning',
                        'Dev' => 'success',
                        default => 'gray',
                    })
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->icon('heroicon-m-envelope')
                    ->copyable()
                    ->copyMessage('E-mail Copiado')
                    ->copyMessageDuration(1500)
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->icon('heroicon-m-phone')
                    ->badge()
                    ->copyable()
                    ->copyMessage('Telephone Copied')
                    ->copyMessageDuration(1500)
                    ->searchable()
                    ->label('Telefone'),
                Tables\Columns\TextColumn::make('wallet')
                    ->color('success')
                    ->label('Saldo')
                    ->numeric()
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('wallet_bonus')
                    ->color('success')
                    ->label('Saldo de bônus')
                    ->numeric()
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('first_deposit')
                    ->label('Primeiro depósito')
                    ->color('success')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->dateTime('d/m/y H:i:s'),
                Tables\Columns\TextColumn::make('last_deposit')
                    ->color('success')
                    ->label('Último depósito')
                    ->numeric()
                    ->money('USD')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                Tables\Columns\TextColumn::make('rollover')
                    ->color('warning')
                    ->numeric()
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('Endereço IP')
                    ->default('N/A')
                    ->searchable()
                    ->color('warning')
                    ->badge(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastro')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable(),
                Tables\Columns\IconColumn::make('banned')
                    ->label('Banido')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->boolean()
            ])
            ->defaultSort('created_at', 'DESC')
            ->filters([
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from')
                            ->label('A partir de'),
                        DatePicker::make('created_until')
                            ->label('Até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->color('warning')
                    ->visible(function ($record) {
                        if (!auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev'])) {
                            return false;
                        }

                        return $record->id !== auth()->id();
                    }),
            ])
            ->headerActions([
                ExportAction::make()
                    ->exporter(UserExporter::class)
                    ->fileName(fn(Export $export): string => "usuários-{$export->getKey()}.csv")
            ])
            ->bulkActions([
                ExportBulkAction::make()
                    ->exporter(UserExporter::class)
                    ->fileName(fn(Export $export): string => "usuários-{$export->getKey()}.csv")
            ]);
    }

    public static function highestPanelRole($record): string
    {
        $names = $record->relationLoaded('panelRoles')
            ? $record->panelRoles->pluck('name')
            : User::query()->find($record->id)?->getRoleNames() ?? collect();

        foreach (['Dev', 'SuperAdmin', 'Admin', 'Support'] as $role) {
            if ($names->contains($role)) {
                return $role;
            }
        }

        return 'none';
    }

    public static function panelRoleLabel(string $role): ?string
    {
        return match ($role) {
            'Support' => 'Suporte',
            'Admin' => 'Admin',
            'SuperAdmin' => 'SuperAdmin',
            'Dev' => 'Dev',
            default => null,
        };
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\UserPaymentsRelationManager::class,
            RelationManagers\UserWithdrawsRelationManager::class,
            RelationManagers\UserBetsRelationManager::class,
            RelationManagers\UserGuestsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
