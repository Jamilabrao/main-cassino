<?php

namespace App\Filament\Pages;

use App\Models\Config;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\FileUpload;
use App\Forms\Components\ThemeSelect;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Split;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ViewField;
use Illuminate\Support\HtmlString;

class Theming extends Page
{
    protected static ?string $navigationIcon = 'uni-brush-alt-o';

    protected static string $view = 'filament.pages.theming';

    protected static ?string $navigationLabel = 'Identidade visual';

    protected static ?string $title = 'Identidade visual';

    protected ?string $subheading = 'Personalize a aparência do site.';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationGroup = 'Personalização';

    public function getBreadcrumbs(): array
    {
        return [
            '' => 'Customização',
        ];
    }

    protected static function getResourcePolicy()
    {
        return \App\Policies\ThemingPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    public ?array $data = [];
    public Config $config;

    public $fonts = ['Inter', 'Roboto', 'Poppins', 'Montserrat', 'Open Sans', 'Lato', 'Nunito', 'Oswald', 'Raleway', 'Roboto Slab', 'Source Sans Pro', 'Ubuntu', 'Varela Round', 'Work Sans', 'Yanone Kaffeesatz', 'Zilla Slab', 'Alegreya', 'Amatic SC', 'Archivo', 'Arvo', 'Asap', 'Bebas Neue', 'Bitter', 'Cabin', 'Cairo', 'Cormorant', 'Crimson Text', 'Dancing Script', 'Dosis', 'Fira Sans', 'Fjalla One', 'Gentium Basic', 'Hind', 'Inconsolata', 'Josefin Sans', 'Karla', 'Lora', 'Merriweather', 'Muli', 'Noto Sans', 'Noto Serif', 'Old Standard TT', 'Oxygen', 'Pacifico', 'Playfair Display', 'PT Sans', 'PT Serif', 'Quicksand', 'Rajdhani', 'Rokkitt', 'Rubik', 'Saira', 'Sarabun', 'Satisfy', 'Signika', 'Slabo', 'Source Serif Pro', 'Space Mono', 'Spectral', 'Titillium Web', 'Ubuntu Mono', 'Vollkorn', 'Yantramanav', 'Zilla Slab', 'Alegreya', 'Amatic SC', 'Archivo', 'Arvo', 'Asap', 'Bebas Neue', 'Bitter', 'Cabin', 'Cairo', 'Cormorant', 'Crimson Text', 'Dancing Script', 'Dosis', 'Fira Sans', 'Fjalla One', 'Gentium Basic', 'Hind', 'Inconsolata', 'Josefin Sans', 'Karla', 'Lora', 'Merriweather', 'Muli', 'Noto Sans', 'Noto Serif', 'Old Standard TT', 'Oxygen', 'Pacifico', 'Playfair Display', 'PT Sans', 'PT Serif', 'Quicksand', 'Rajdhani', 'Rokkitt', 'Rubik', 'Saira', 'Sarabun', 'Satisfy', 'Signika', 'Slabo', 'Source Serif Pro', 'Space Mono', 'Spectral', 'Titillium Web', 'Ubuntu Mono', 'Vollkorn', 'Yantramanav', 'Zilla Slab'];

    public function mount(): void
    {
        $this->config = Config::first(['*', 'scripts']);
        $this->form->fill($this->config->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                // Section::make("Marca")
                //     ->icon('uni-image-edit-o')
                //     ->schema([
                //         FileUpload::make('logomarca')
                //             ->image()
                //             ->directory('storage')
                //             ->disk('public')
                //             ->label('Logo'),
                //         FileUpload::make('favicon')
                //             ->image()
                //             ->directory('storage')
                //             ->disk('public')
                //             ->label('Favicon'),
                //     ])->columns(2),

                Grid::make([
                    'default' => 1,
                    'md' => 20,
                ])->schema([
                    Section::make("Aparência")
                        ->icon('uni-brush-alt-o')
                        ->columnSpan(12)
                        ->schema([
                            // ThemeSelect::make('primary_color')
                            //     ->label(''),
                            Grid::make(3)
                                ->schema([
                                    ToggleButtons::make('primary_color')
                                        ->label('Cor principal')
                                        ->options(function () {
                                            $colors = [
                                                '#00ACFF' => 'Azul',
                                                '#5bdd65' => 'Verde',
                                                '#FFDC19' => 'Dourado',
                                                '#FF1F25' => 'Vermelho',
                                                '#FF8026' => 'Laranja',
                                                '#A42EFF' => 'Roxo',
                                                '#db2777' => 'Rosa',
                                            ];

                                            foreach ($colors as $color => $label) {
                                                $colors[$color] = new HtmlString(
                                                    '
                                                <div style="display: flex; align-items: center; gap: 5px;">
                                                    <span style="background:' . $color . '; border: 1px solid #262626; border-radius:100px; width:11px; height:11px; display:inline-block;"></span>'
                                                        . $label .
                                                        '</div>'
                                                );
                                            }

                                            return $colors;
                                        })
                                        ->colors([
                                            '#00ACFF' => 'Azul',
                                            '#5bdd65' => 'Verde',
                                            '#FFDC19' => 'Dourado',
                                            '#FF1F25' => 'Vermelho',
                                            '#A42EFF' => 'Roxo',
                                            '#FF8026' => 'Laranja',
                                            '#db2777' => 'Rosa',
                                        ])
                                        ->inline()
                                        ->columnSpan(2),
                                    ColorPicker::make('primary_color')
                                        ->label('Cor principal personalizada')
                                        ->columnSpan(1),
                                ])
                                ->extraAttributes(['style' => 'width: fit-content; flex-wrap: wrap;']),

                            ToggleButtons::make('bg_color')
                                ->label('Cor de fundo')
                                ->inline()
                                ->options(function () {
                                    $colors = [
                                        '#000000' => '',
                                        '#0c0a09' => '',
                                        '#171717' => '',
                                        '#212425' => '',
                                        '#323637' => '',
                                        '#09090b' => '',
                                        '#030712' => '',
                                        '#020617' => '',
                                    ];

                                    foreach ($colors as $color => $label) {
                                        $colors[$color] = new HtmlString(
                                            '
                                            <div style="background:' . $color . ';border-radius:8px;position:absolute;top:1.5px;left:1.5px;bottom:1.5px;right:1.5px;"></div>'
                                        );
                                    }

                                    return $colors;
                                }),

                            ToggleButtons::make('surface_color')
                                ->label('Cor da barra lateral e do topo')
                                ->inline()
                                ->options(function () {
                                    $colors = [
                                        '#000000' => '',
                                        '#0c0a09' => '',
                                        '#171717' => '',
                                        '#212425' => '',
                                        '#323637' => '',
                                        '#09090b' => '',
                                        '#030712' => '',
                                        '#020617' => '',
                                    ];

                                    foreach ($colors as $color => $label) {
                                        $colors[$color] = new HtmlString(
                                            '
                                            <div style="background:' . $color . ';border-radius:8px;position:absolute;top:1.5px;left:1.5px;bottom:1.5px;right:1.5px;"></div>'
                                        );
                                    }

                                    return $colors;
                                }),

                            ToggleButtons::make('border_radius')
                                ->label('Formato do botão')
                                ->inline()
                                ->options([
                                    '0px' => '0px',
                                    '0.4rem' => '0.4rem',
                                    '0.75rem' => '0.75rem',
                                    '9999px' => '9999px',
                                ]),

                            Select::make('font')
                                ->label('Fonte padrão')
                                ->options(function () {
                                    $fonts = $this->fonts;
                                    $fonts = array_map(function ($font) {
                                        return [$font => '<span style="font-family: \'' . $font . '\'; font-size:1rem">' . $font . '</span>'];
                                    }, $fonts);
                                    $fonts = call_user_func_array('array_merge', $fonts);
                                    return $fonts;
                                })
                                ->allowHtml()
                                ->searchable()
                                ->extraAttributes(['style' => 'width: clamp(100px, 100%, 245px);']),
                        ])
                        ->columns(1),

                    ViewField::make('preview')
                        ->label('Pré-visualização')
                        ->columnSpan(8)
                        ->view('filament.preview-theme')
                ]),

                Section::make("Scripts adicionais")
                    ->icon('heroicon-o-code-bracket')
                    ->description('Use para adicionar scripts de rastreamento, pop-ups, canal de suporte e outros.')
                    ->schema([
                        Textarea::make('scripts')
                            ->label('')
                            ->placeholder("<script>...</script>")
                            ->rows(16),
                    ])
                    ->columns(1)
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

    public function submit(): void
    {
        $data = $this->form->getState();
        $data['scripts'] = strip_tags($data['scripts'], '<div><span><img><p><a><b><i><u><br><strong><em><ul><ol><li><table><tr><td><th><h1><h2><h3><h4><h5><h6><blockquote><pre><code><script><style>');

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


            if ($this->config->update($data)) {

                Notification::make()
                    ->title('Dados alterados')
                    ->body('Dados alterados com sucesso!')
                    ->success()
                    ->send();
            }
        } catch (\Exception $exception) {
            dd($exception);
            Notification::make()
                ->title('Erro ao alterar os dados!')
                ->body('Erro ao alterar os dados!')
                ->danger()
                ->send();
        }
    }
}
