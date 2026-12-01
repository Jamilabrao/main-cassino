<?php

// admin

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Clusters\Settings;
use App\Models\Config;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Components\Actions\Action;

class Seo extends Page
{
    protected static function getResourcePolicy()
    {
        return \App\Policies\SettingsPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    protected static ?string $cluster = Settings::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string $view = 'filament.clusters.settings.pages.seo';

    protected static ?string $navigationLabel = 'SEO';

    protected static ?string $title = 'SEO';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationGroup = 'Configurações';

    public ?array $data = [];
    public Config $config;

    public function mount(): void
    {
        $this->config = Config::first();
        $this->form->fill($this->config->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([

                Section::make("SEO")
                    ->icon('heroicon-m-globe-europe-africa')
                    ->schema([
                        TextInput::make('website_name')
                            ->prefixIcon('heroicon-s-home')
                            ->label('Título do site')
                            ->maxLength(5)
                            ->maxLength(191),
                        TextInput::make('websiteurl')
                            ->prefixIcon('heroicon-m-globe-europe-africa')
                            ->disabled()
                            ->label('Domínio')
                            ->maxLength(191),
                        Textarea::make('description')
                            ->label('Descrição')
                            ->maxLength(6)
                            ->maxLength(225)
                            ->rows(5)
                            ->autosize(),
                        TagsInput::make('keywords')
                            ->prefixIcon('heroicon-o-key')
                            ->label('Palavras-chave')
                            ->splitKeys(['Tab', 'Enter'])
                            ->reorderable()
                            ->separator(',')
                            ->nestedRecursiveRules([
                                'min:3',
                                'max:255',
                            ])
                    ])->columns(1),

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

            if (!auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev'])) {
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

            $config = Config::first();

            if (!empty($config)) {

                if ($config->update($this->data)) {

                    Notification::make()
                        ->title('Dados alterados')
                        ->body('Dados alterados com sucesso!')
                        ->success()
                        ->send();
                }
            }
        } catch (Halt $exception) {
            Notification::make()
                ->title('Erro ao alterar os dados!')
                ->body('Erro ao alterar os dados!')
                ->danger()
                ->send();
        }
    }
}
