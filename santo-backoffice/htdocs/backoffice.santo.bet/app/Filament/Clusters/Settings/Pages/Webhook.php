<?php

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Clusters\Settings;
use Filament\Pages\Page;
use App\Models\Webhook as WebhookModel;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Components\Actions\Action;
use Filament\Notifications\Notification;

class Webhook extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-command-line';

    protected static string $view = 'filament.clusters.settings.pages.webhook';

    protected static ?string $cluster = Settings::class;

    protected static ?string $navigationGroup = 'Marketing';

    protected static ?int $navigationSort = 6;

    public ?array $data = [];
    public WebhookModel $webhook;

    public function mount(): void
    {

        $this->webhook = WebhookModel::first();
        $this->form->fill($this->webhook->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([

                Section::make("Endpoints")
                    ->icon('heroicon-o-command-line')
                    ->schema([
                        TextInput::make('register')
                            ->prefixIcon('heroicon-m-globe-europe-africa')
                            ->label('Cadastro')
                            ->maxLength(191),
                        TextInput::make('login')
                            ->prefixIcon('heroicon-m-globe-europe-africa')
                            ->label('Login')
                            ->maxLength(191),
                        TextInput::make('payment')
                            ->prefixIcon('heroicon-m-globe-europe-africa')
                            ->label('Depósito gerado')
                            ->maxLength(191),
                        TextInput::make('payment_paid')
                            ->prefixIcon('heroicon-m-globe-europe-africa')
                            ->label('Depósito pago')
                            ->maxLength(191),
                        TextInput::make('withdraw')
                            ->prefixIcon('heroicon-m-globe-europe-africa')
                            ->label('Saque solicitado')
                            ->maxLength(191),
                        TextInput::make('withdraw_paid')
                            ->prefixIcon('heroicon-m-globe-europe-africa')
                            ->label('Saque pago')
                            ->maxLength(191),
                    ])->columns(1),

                    \App\Services\TwoFactorGuard::field(),

            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Salvar')
                ->action(fn() => $this->submit())
                ->submit('submit'),
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data;
    }

    public function submit(): void
    {
        try {

            if (!auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev', 'Support'])) {
                Notification::make()
                    ->title('Atenção')
                    ->body('Você não tem permissão para alterar estes campos.')
                    ->danger()
                    ->send();
                return;
            }

            if (env('APP_DEMO')) {
                Notification::make()
                    ->title('Atenção')
                    ->body('Esta alteração não pode ser feita na versão de demonstração.')
                    ->danger()
                    ->send();
                return;
            }

            if (!\App\Services\TwoFactorGuard::consume($this->data)) {
                return;
            }

            $webhook = WebhookModel::first();

            if (!empty($webhook)) {

                if ($webhook->update($this->data)) {

                    Notification::make()
                        ->title('Dados alterados')
                        ->body('Dados alterados com sucesso!')
                        ->success()
                        ->send();
                }
            }
        } catch (\Exception $e) {
            Notification::make()
                ->title('Erro ao alterar os dados!')
                ->body('Erro ao alterar os dados!')
                ->danger()
                ->send();
        }
    }
}
