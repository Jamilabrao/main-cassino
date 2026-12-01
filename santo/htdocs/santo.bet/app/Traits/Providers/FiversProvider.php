<?php

namespace App\Traits\Providers;

use App\Models\GameProvider;
use App\Models\GamesApi;
use Illuminate\Support\Facades\Http;

trait FiversProvider
{
    public function launchFivers($gameCode, $providerCode = null): string
    {
        $distributor = GameProvider::where('provider_name', 'FIVERS')
            ->where('is_active', 1)
            ->firstOrFail();

        $game = GamesApi::where('slug', 'casino/' . request()->slug)->first();
        $provider = $game?->provider_name ?: ($providerCode ?: (string) str(request()->slug)->before('/'));
        $code = $game?->game_id ?: $gameCode;

        $response = Http::acceptJson()
            ->timeout(20)
            ->post('https://api.playfivers.com/api/v2/game_launch', [
                'agentToken' => $distributor->agent_token,
                'secretKey' => $distributor->agent_secret,
                'user_code' => (string) auth()->id(),
                'game_code' => (string) $code,
                'provider' => (string) $provider,
                'game_original' => (bool) ($game->original ?? false),
                'user_balance' => round((float) auth()->user()->wallet, 2),
                'lang' => 'pt',
            ]);

        $launchUrl = $response->json('launch_url');
        $status = $response->json('status');
        $opened = filled($launchUrl) && ($status === true || $status === 1 || $response->json('msg') === 'SUCCESS');

        if (!$response->successful() || !$opened) {
            abort(response()->json([
                'error' => $response->json('msg') ?: 'Não foi possível abrir o jogo.',
            ], 400));
        }

        return $launchUrl;
    }
}
