<?php

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Clusters\Settings;
use Filament\Pages\Page;
use App\Models\Config;
use App\Models\SocialUrl;
use Filament\Actions\Action;
use Filament\Forms\Form;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;

class SocialMedia extends Page
{
    protected static ?string $navigationIcon = 'uni-comment-alt-chart-lines-o';

    protected static string $view = 'filament.clusters.settings.pages.social-media';

    protected static ?string $cluster = Settings::class;

    protected static ?string $title = 'Social Mídia';

    protected static ?string $slug = 'social-media';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationGroup = 'Marketing';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev', 'Support']);
    }

    public ?array $data = [];
    public SocialUrl $socialUrl;
    public Config $configs;

    public function mount(): void
    {

        $this->socialUrl = SocialUrl::first();
        $this->configs = Config::first();

        $this->form->fill($this->socialUrl->toArray() + [
            'fb_pixel_id' => $this->configs->fb_pixel_id,
            'gtm_id' => $this->configs->gtm_id,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make("Redes sociais")
                    ->icon('uni-comment-alt-share-o')
                    ->description('Informe os links das redes sociais para exibir no site.')
                    ->schema([
                        TextInput::make('instagram_url')
                            ->label('Instagram URL')
                            ->prefixIcon('si-instagram')
                            ->maxLength(255),
                        TextInput::make('whatsapp_url')
                            ->label('Whatsapp URL')
                            ->prefixIcon('si-whatsapp')
                            ->maxLength(255),
                        TextInput::make('telegram_url')
                            ->label('Telegram URL')
                            ->prefixIcon('si-telegram')
                            ->maxLength(255),
                        TextInput::make('youtube_url')
                            ->label('Youtube URL')
                            ->prefixIcon('si-youtube')
                            ->maxLength(255),
                    ])
                    ->columns(2),
                Section::make("Jivo Chat")
                    ->icon('heroicon-m-chat-bubble-left-right')
                    ->description('O Jivo Chat permite que os visitantes entrem em contato com dúvidas.')
                    ->schema([
                        TextInput::make('jivo_url')
                            ->label('Jivo URL')
                            ->prefix('https')
                            ->maxLength(255),
                    ]),
                Section::make("Google Tag Manager")
                    ->icon('heroicon-m-tag')
                    ->description('O Google Tag Manager permite gerenciar tags de rastreamento, análise e conversão do site.')
                    ->schema([
                        TextInput::make('gtm_id')
                            ->label('ID do Google Tag Manager')
                            ->prefix('GTM-ID')
                            ->maxLength(255)
                    ]),
                Section::make("Pixel do Facebook")
                    ->icon('heroicon-m-tag')
                    ->description('O pixel do Facebook acompanha o comportamento dos clientes. Esses dados ajudam no marketing, inclusive em anúncios de remarketing.')
                    ->schema([
                        TextInput::make('fb_pixel_id')
                            ->label('ID do pixel do Facebook')
                            ->prefix('FB-ID')
                            ->maxLength(255),
                    ]),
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

            $this->socialUrl->update($this->data);

            $this->configs->update([
                'fb_pixel_id' => $this->data['fb_pixel_id'],
                'gtm_id' => $this->data['gtm_id'],
            ]);

            Notification::make()
                ->title('Dados alterados')
                ->body('Dados alterados com sucesso!')
                ->success()
                ->send();
        } catch (Halt $exception) {
            Notification::make()
                ->title('Erro ao alterar os dados!')
                ->body('Erro ao alterar os dados!')
                ->danger()
                ->send();
        }
    }
}
