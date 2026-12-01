<?php

namespace App\Filament\Pages;

use App\Models\Category;
use App\Models\Config;
use App\Models\GamesApi;
use Filament\Pages\Page;
use Filament\Forms\Form;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\{ColorPicker, Grid, Repeater, Select, TextInput, ViewField};
use Filament\Forms\Components\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class SidebarLinks extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationLabel = 'Barra de navegação';

    protected static ?string $title = 'Barra de navegação';

    protected ?string $subheading = 'Links que aparecem na barra lateral do site.';

    protected static ?string $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationGroup = 'Personalização';

    protected static ?int $navigationSort = 8;

    protected static string $view = 'filament.pages.sidebar-links';

    public function getBreadcrumbs(): array
    {
        return [
            '' => 'Customização',
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    public Config $configs;
    public array $data = [];

    public function mount()
    {
        $groups = DB::table('sidebar_links')
            ->orderBy('order_value')
            ->get()

            ->groupBy('group_name')
            ->map(function ($group) {
                return [
                    'name' => $group->first()->group_name,
                    'links' => $group->map(function ($link) {
                        return [
                            'url' => $link->url,
                            'destination' => $this->destinationFor($link->url),
                            'name' => $link->name,
                            'icon' => $link->icon,
                            'color' => $link->color,
                        ];
                    })->toArray(),
                ];
            });

        $butonsGroup = $groups->pull('buttons')['links'];
        $linkGroups = $groups->toArray();

        // $this->data['groups'] = $groups;
        $this->form->fill([
            'buttons' => $butonsGroup,
            'groups' => $linkGroups,
        ]);

        $this->configs = Config::first();
    }

    public function form(Form $form): Form
    {
        // Buscar todos os arquivos svg da pasta /public/images/icons
        $iconsPath = public_path('images/icons') . '/*.svg';
        $iconFiles = glob($iconsPath);
        $svgIcons = collect($iconFiles)
            ->map(fn($icon) => str($icon)->after('/icons/')->before('.svg')->toString())
            ->mapWithKeys(fn($icon) => [
                $icon => Blade::render("<img src='/images/icons/" . $icon . ".svg' width='24'>")
            ])
            ->toArray();

        $emojiIcons = ['🚀', '💥', '📢', '🚨', '🏆', '🥇', '🎁', '🎲', '🕹️', '🎮', '🎯', '🏹', '⚔️', '🤑', '💵', '💰', '🪙', '🎉', '🪄', '✨', '🔮', '🔥', '🍀', '⚡', '👑', '🔔', '🧪', '💣', '📱', '💡', '🐎', '🏎️', '⚠️',];
        $emojiIcons = array_combine($emojiIcons, $emojiIcons);

        return $form
            ->statePath('data')
            ->schema([
                Grid::make([
                    'default' => 1,
                    'md' => 20,
                ])->schema([
                    Grid::make(1)->columnSpan(15)->schema([

                        $this->geRepeatertLinks(name: 'buttons', icons: $emojiIcons, showColorField: true)
                            ->label('Botões em destaque')
                            ->columns(12),

                        Repeater::make('groups')
                            ->label('Grupos de links')
                            ->addActionLabel('Criar novo grupo')
                            ->reorderAction(fn(Action $action) => $action->tooltip('Arraste para mudar a ordem dos grupos'))
                            ->deletable()
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nome do grupo:')
                                    ->required()
                                    ->maxLength(20)
                                    ->extraAttributes([
                                        'style' => 'max-width: 460px'
                                    ]),
                                $this->geRepeatertLinks(name: 'links', icons: $svgIcons),
                            ]),
                    ]),

                    ViewField::make('preview')
                        ->columnSpan(5)
                        ->view('filament.preview-sidebar-links')
                ])
            ]);
    }

    public function geRepeatertLinks(string $name, array $icons, bool $showColorField = false): Repeater
    {
        return Repeater::make($name)
            ->addActionLabel('Adicionar link')
            ->reorderAction(fn(Action $action) => $action->tooltip('Arraste para mudar a ordem dos links'))
            ->reorderableWithButtons()
            ->itemLabel(function (array $state) {
                return new HtmlString("<div class='fi-fo-repeater-item-label'>
                    <img src='/images/icons/" . $state['icon'] . ".svg' width='20' style='display: " . ($state['icon'] ? 'block' : 'none') . "'>"
                    . $state['name'] . '
                </div>');
            })
            ->columns(10)
            ->collapsible()
            ->schema([
                TextInput::make('name')
                    ->label('Texto:')
                    ->required()
                    ->live(onBlur: true)
                    ->columnSpan([
                        'default' => 1,
                        'md' => 3,
                    ]),
                Select::make('destination')
                    ->label('Destino:')
                    ->helperText('Escolha um provedor ou pesquise um jogo. O endereço é preenchido sozinho.')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->optionsLimit(100)
                    ->searchPrompt('Pesquise um provedor ou jogo')
                    ->noSearchResultsMessage('Nada encontrado')
                    ->options(fn () => $this->destinationOptions())
                    ->getSearchResultsUsing(fn (string $search) => $this->searchDestinations($search))
                    ->getOptionLabelUsing(fn ($value) => $this->destinationLabel($value))
                    ->live()
                    ->columnSpan([
                        'default' => 1,
                        'md' => 5,
                    ]),
                TextInput::make('url')
                    ->label('Endereço personalizado:')
                    ->placeholder('/user/refers')
                    ->visible(fn ($get) => $get('destination') === 'custom')
                    ->required(fn ($get) => $get('destination') === 'custom')
                    ->maxLength(255)
                    ->columnSpan([
                        'default' => 1,
                        'md' => 10,
                    ]),
                Select::make('icon')
                    ->label('Ícone:')
                    ->options($icons)
                    ->extraAttributes([
                        'class' => 'icon-selector',
                    ])
                    ->searchable()
                    ->optionsLimit(1000)
                    ->preload()
                    ->live(onBlur: true)
                    ->allowHtml()
                    ->columnSpan([
                        'default' => 1,
                        'md' => 2,
                    ]),
                ColorPicker::make('color')
                    ->label('Cor:')
                    ->visible($showColorField)
                    ->columnSpan([
                        'default' => 1,
                        'md' => 2,
                    ]),
            ]);
    }

    public function submit()
    {
        $data = $this->form->getState();
        $linkgroups = $data['groups'];

        $buttonsGroup = [
            'name' => 'buttons',
            'links' => $data['buttons'],
        ];
        $groups = array_merge([$buttonsGroup], $linkgroups);

        // Mapear para o formato que será salvo no banco de dados
        $links = collect($groups)
            ->map(function ($group) {
                return collect($group['links'])
                    ->map(function ($link, $index) use ($group) {
                        if (($link['destination'] ?? 'custom') !== 'custom') {
                            $link['url'] = $link['destination'];
                        }

                        unset($link['destination']);
                        $link['group_name'] = $group['name'];
                        $link['order_value'] = $index;

                        return $link;
                    })
                    ->toArray();
            })
            ->flatten(1)
            ->toArray();


        DB::table('sidebar_links')->truncate();

        DB::table('sidebar_links')->insert($links);

        Notification::make()
            ->title('Alterações salvas!')
            ->success()
            ->send();
    }

    private function destinationFor(string $url): string
    {
        return str_starts_with($url, '/casino/') ? $url : 'custom';
    }

    private function destinationOptions(): array
    {
        return [
            'Outro' => [
                'custom' => 'Endereço personalizado',
            ],
            'Provedores' => $this->providerChoices(),
        ];
    }

    private function providerChoices(?string $search = null): array
    {
        return Category::query()
            ->whereNotNull('category_provider')
            ->where('category_provider', '!=', '')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($categories) use ($search) {
                    $categories->where('category_name', 'like', '%' . $search . '%')
                        ->orWhere('category_provider', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('category_name')
            ->limit(100)
            ->get()
            ->mapWithKeys(fn (Category $category) => [
                '/casino/' . rawurlencode($category->category_provider) => $category->category_name,
            ])
            ->all();
    }

    private function searchDestinations(string $search): array
    {
        $search = trim($search);

        if ($search === '') {
            return $this->destinationOptions();
        }

        $games = GamesApi::query()
            ->where('status', 1)
            ->where('name', 'like', '%' . $search . '%')
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->mapWithKeys(fn (GamesApi $game) => [
                '/' . ltrim($game->slug, '/') => $game->name . ' · ' . $game->provider_name,
            ])
            ->all();

        $results = [
            'Outro' => [
                'custom' => 'Endereço personalizado',
            ],
            'Provedores' => $this->providerChoices($search),
        ];

        if ($games !== []) {
            $results['Jogos'] = $games;
        }

        return $results;
    }

    private function destinationLabel(?string $value): string
    {
        if ($value === null || $value === '' || $value === 'custom') {
            return 'Endereço personalizado';
        }

        $path = ltrim($value, '/');
        $parts = explode('/', $path);

        if (count($parts) === 2 && $parts[0] === 'casino') {
            $provider = rawurldecode($parts[1]);
            $name = Category::query()->where('category_provider', $provider)->value('category_name');

            return $name ? 'Provedor: ' . $name : $value;
        }

        $game = GamesApi::query()->where('slug', $path)->first()
            ?? GamesApi::query()->whereRaw('LOWER(slug) = ?', [strtolower($path)])->first();

        if ($game) {
            return 'Jogo: ' . $game->name . ' · ' . $game->provider_name;
        }

        return $value;
    }
}
