<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        "category_name",
        "category_id",
        "category_provider",
        "position",
        "is_active",
        "created_at",
        "updated_at"
    ];

    protected $appends = ['name'];

    public function games ()
    {
        return $this->gamesByProvider($this->category_provider);
    }

    public function listedGames ()
    {
        return $this->gamesByProvider($this->providerNameWithGames());
    }

    public function providerNameWithGames (): string
    {
        $name = (string) $this->category_provider;

        if ($this->providerHasGames($name)) {
            return $name;
        }

        $normalized = $this->normalizeProvider($name);
        $match = GamesApi::query()
            ->where('status', 1)
            ->distinct()
            ->pluck('provider_name')
            ->first(fn ($provider) => $this->normalizeProvider((string) $provider) === $normalized);

        if (is_string($match) && $match !== '') {
            return $match;
        }

        $alias = [
            'pragmatic slot' => 'PRAGMATIC',
            'pragmatic play' => 'OFICIAL - PRAGMATIC LIVE',
            'evolution' => 'OFICIAL - EVOLUTION LIVE',
            'ezugi' => 'OFICIAL - EZUGI',
            'spribe' => 'OFICIAL - SPRIBE',
        ][strtolower(trim($name))] ?? null;

        if (is_string($alias) && $this->providerHasGames($alias)) {
            return $alias;
        }

        return $name;
    }

    private function gamesByProvider (string $provider)
    {
        return GamesApi::where('provider_name', $provider)
            ->activeDistributor()
            ->where('status', 1)
            ->orderBy('order_value', 'ASC')
            ->get();
    }

    private function providerHasGames (string $provider): bool
    {
        return GamesApi::query()
            ->activeDistributor()
            ->where('status', 1)
            ->where('provider_name', $provider)
            ->exists();
    }

    private function normalizeProvider (string $provider): string
    {
        return strtolower((string) preg_replace('/[^a-z0-9]/i', '', $provider));
    }

    public function getNameAttribute ()
    {
        return $this->category_provider;
    }

}
