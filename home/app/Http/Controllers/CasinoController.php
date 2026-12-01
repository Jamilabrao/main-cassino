<?php

namespace App\Http\Controllers;

use App\Models\BetRiskLog;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Config;
use App\Models\GameHistory;
use App\Models\GamesApi;
use App\Traits\Providers\{ElloProvider, HypetechProvider, TLTProvider, FiversProvider, XGamingProvider};

class CasinoController extends Controller
{
    use HypetechProvider, TLTProvider, FiversProvider, XGamingProvider, ElloProvider;

    protected Config $configs;

    public function __construct()
    {
        $this->configs = Config::first();
    }

    public function homeGames (Request $request)
    {
        $categories = Category::query()
            ->where('is_active', 1)
            ->orderBy('position', 'ASC')
            ->get()
            ->each(function ($category) {
                $category->games = $category->games();
            });

        $top_games = cache()->remember('top_games', today()->addWeek(), function () {
            $topBets = GameHistory::query()
                ->selectRaw('game, count(*) as bets_count')
                ->where('action', 'bet')
                ->groupBy('game')
                ->orderByDesc('bets_count')
                // ->whereDate('created_at', '>=', today()->subDays(30))
                ->limit(10)
                ->get();

            if ($topBets->count() == 0) return collect([]);

            $gameIds = $topBets->pluck('game');
            $games = GamesApi::activeDistributor()->whereIn('game_id', $gameIds)
                ->orderByRaw('FIELD(game_id, ' . $gameIds->map(fn ($item) => "'$item'")->join(',') . ')')
                ->get();

            return $games;
        });

        $top_winners = cache()->remember('top_winners', today()->addDay(), function () use ($top_games) {
            $randomGames = GamesApi::activeDistributor()->inRandomOrder()
                ->take(10 - $top_games->count())
                ->get();
            $randomGames = $top_games->merge($randomGames);

            if ($randomGames->isEmpty()) {
                return collect([]);
            }

            return collect(range(1, 10))
                ->map(function () use ($randomGames) {
                    $game = $randomGames->random();
                    return [
                        'name' => fake('pt_BR')->firstName() . ' ' . str(fake('pt_BR')->lastName())->take(4)->mask('*', 1),
                        'amount' => rand(420, 950),
                        'game_name' => $game->name,
                        'game_image' => $game->image,
                    ];
                })
                ->sortByDesc('amount')
                ->values();
        });

        return compact('top_games', 'top_winners', 'categories');
    }

    public function game (Request $request)
    {
        $game = GamesApi::activeDistributor()->where('slug', 'casino/' . $request->slug)->firstOrFail();

        abort_if($game->status != 1, 404);

        return $game;
    }

    public function filter (Request $request)
    {
        $request->validate([
            'term'     => ['sometimes', 'string', 'max:100'],
            'provider' => ['sometimes', 'string'],
            'page'     => ['sometimes', 'integer'],
            'per_page'  => ['sometimes', 'integer', 'max:50'],
        ]);

        $games = GamesApi::query()
            ->activeDistributor()
            ->where('status', 1)
            ->when($request->has('search'), function ($query) use ($request) {
                $search = $this->prepareSearchQuery($request->search);

                $query->whereRaw('LOWER(name) LIKE ?', "%$search%");
            })
            ->when($request->has('provider'), function ($query) use ($request) {
                $provider = str_replace('jogos-', '', $request->provider);
                $provider = str_replace('-', ' ', $provider);

                $query->where('provider_name', $provider);
            })
            ->orderBy('order_value', 'ASC')
            ->paginate(
                page: $request->page,
                perPage: $request->per_page ?? 50
            );

        return $games;
    }

    public function category (string $slug)
    {
        $category = Category::where('category_provider', $slug)->firstOrFail();
        $category->games = $category->listedGames();

        return $category;
    }

    public function startGame (Request $request)
    {
        $request->validate([
            'slug'     => ['required', 'string'],
            'platform' => ['required', 'in:WEB,MOBILE'],
        ]);


        $user = auth()->user();
        $game = GamesApi::activeDistributor()
            ->where('slug', 'casino/' . $request->slug)
            ->where('status', 1)
            ->firstOrFail();

        if (!$game) {
            return response()->json([
                'error' => 'Game not found'
            ], 404);
        }
        if ($user->banned == 1 || !is_null($user->deleted_at)) {
            return response()->json([
                'error' => 'User banned'
            ], 403);
        }
        if ($user->banned_from_playing == 1 && $game->distribution !== 'PG Soft') {
            return response()->json([
                'error' => 'Banned from playing on this provider'
            ], 403);
        }

        $providerCode = (string) str(request()->slug)->before('/')->upper();
        $gameCode = (string) str(request()->slug)->after('/');

        $methodName = (string) str($game->distribution)->lower()->ucfirst()->prepend('launch');

        if (method_exists($this, $methodName)) {
            $gameURL = $this->{$methodName}($gameCode, $providerCode);
        } else {
            throw new \Exception("Método $methodName não encontrado.");
        }

        return $game->toArray() + [
            'gameURL' => $gameURL,
        ];
    }

    public function gaming ()
    {
        $risks = BetRiskLog::where('email', auth()->user()->email)
            ->where('status', 'pending')
            ->get();

        $risks->each->update(['status' => 'viewed']);

        return $risks->count();
    }




    protected function prepareSearchQuery (string $query)
    {
        $acentos = [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'Á' => 'A', 'À' => 'A', 'Ã' => 'A', 'Â' => 'A', 'Ä' => 'A',
            'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I',
            'Ó' => 'O', 'Ò' => 'O', 'Õ' => 'O', 'Ô' => 'O', 'Ö' => 'O',
            'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
            'ç' => 'c', 'Ç' => 'C',
        ];

        return (string) str($query)
            ->trim()
            ->squish()
            ->lower()
            // Remove acentuação
            ->pipe(fn ($value) => strtr($value, $acentos))
            // Remove pontuação
            ->replaceMatches('/[^\w\s]/u', '');
    }
}
