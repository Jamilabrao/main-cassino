<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class PlayfiversCatalog
{
    public function sync(): array
    {
        set_time_limit(300);

        $response = Http::acceptJson()
            ->timeout(120)
            ->get('https://api.playfivers.com/api/v2/games');

        $games = $response->json('data');

        if (!$response->successful() || !is_array($games)) {
            throw new RuntimeException($response->json('msg') ?: 'A Playfivers não devolveu a listagem de jogos.');
        }

        $keepsOriginal = $this->prepareTable();
        $rows = [];
        $providers = [];
        $skipped = 0;

        foreach ($games as $game) {
            $provider = $game['provider']['name'] ?? null;
            $code = $game['game_code'] ?? null;

            if (!is_string($provider) || $provider === '' || $code === null || $code === '') {
                $skipped++;
                continue;
            }

            $slug = 'casino/' . $provider . '/' . $code;

            if (strlen($slug) > 255) {
                $skipped++;
                continue;
            }

            $providers[$provider] = true;
            $row = [
                'provider_name' => mb_substr($provider, 0, 255),
                'slug' => $slug,
                'game_id' => mb_substr((string) $code, 0, 255),
                'name' => mb_substr((string) ($game['name'] ?? $code), 0, 255),
                'image' => mb_substr((string) ($game['image_url'] ?? ''), 0, 1024) ?: null,
                'distribution' => 'FIVERS',
                'status' => !empty($game['status']) ? 1 : 0,
                'order_value' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($keepsOriginal) {
                $row['original'] = !empty($game['original']) ? 1 : 0;
            }

            $rows[] = $row;
        }

        $update = ['provider_name', 'game_id', 'name', 'image', 'distribution', 'status', 'order_value', 'updated_at'];

        if ($keepsOriginal) {
            $update[] = 'original';
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('games_api')->upsert($chunk, ['slug'], $update);
        }

        $categories = $this->ensureCategories(array_keys($providers));

        return [
            'games' => count($rows),
            'skipped' => $skipped,
            'categories' => $categories,
        ];
    }

    private function prepareTable(): bool
    {
        if (!Schema::hasColumn('games_api', 'original')) {
            Schema::table('games_api', function (Blueprint $table) {
                $table->boolean('original')->default(false);
            });
        }

        $indexed = collect(DB::select('SHOW INDEX FROM games_api'))->contains(
            fn ($index) => $index->Column_name === 'slug' && (int) $index->Non_unique === 0
        );

        if (!$indexed) {
            Schema::table('games_api', function (Blueprint $table) {
                $table->unique('slug', 'games_api_slug_unique');
            });
        }

        return true;
    }

    private function ensureCategories(array $providers): int
    {
        $existing = DB::table('categories')->pluck('category_provider')->filter()->all();
        $existing = array_flip($existing);
        $position = (int) DB::table('categories')->max('position');
        $created = 0;

        foreach ($providers as $provider) {
            if (isset($existing[$provider])) {
                continue;
            }

            $position++;
            DB::table('categories')->insert([
                'category_name' => $provider,
                'category_provider' => $provider,
                'position' => $position,
                'is_active' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $created++;
        }

        return $created;
    }
}
