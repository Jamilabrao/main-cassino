<?php

namespace App\Http\Controllers;

use App\Models\BetRiskLog;
use App\Models\Config;
use App\Models\GameHistory;
use App\Models\GameProvider;
use App\Models\User;
use App\Traits\AffiliateRewards;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FiversController extends Controller
{
    use AffiliateRewards;

    private $agent_code;
    private $agent_secret;
    private $max_risk;
    private $manage_risk;

    public function __construct()
    {
        $config = Config::query()->first();
        $this->max_risk = (float) ($config->max_risk ?? 0);
        $this->manage_risk = (bool) ($config->manage_risk ?? false);

        $credentials = GameProvider::where('provider_name', 'FIVERS')->first();
        $this->agent_code = (string) ($credentials->agent_code ?? '');
        $this->agent_secret = (string) ($credentials->agent_secret ?? '');
    }

    public function webhookFivers(Request $request)
    {
        $type = strtoupper((string) $request->input('type', ''));
        $method = (string) $request->input('method', '');

        if ($type === 'BALANCE' || $method === 'user_balance') {
            return $this->balance($request->input('user_code'));
        }

        if (!in_array($type, ['WINBET', 'REFUND'], true) && $method !== 'transaction') {
            return $this->error('ERROR_INTERNAL', 500);
        }

        if (!$this->credentialsMatch($request)) {
            return $this->error('ERROR_INTERNAL', 400);
        }

        return $this->applyTransaction($request, $type === 'REFUND');
    }

    private function balance($userCode)
    {
        $user = $this->findPlayer($userCode);

        if (!$user) {
            return $this->error('INVALID_USER', 404);
        }

        return $this->ok((float) $user->wallet);
    }

    private function applyTransaction(Request $request, bool $refund)
    {
        $game = $this->gamePayload($request);
        $user = $this->findPlayer($request->input('user_code'));

        if (!$user) {
            return $this->error('INVALID_USER', 404);
        }

        $txnId = (string) ($game['txn_id'] ?? '');

        if ($txnId === '') {
            return $this->error('ERROR_INTERNAL', 400);
        }

        $historyId = $refund ? $txnId . ':refund' : $txnId;
        $bet = round((float) ($game['bet'] ?? $game['bet_money'] ?? 0), 2);
        $win = round((float) ($game['win'] ?? $game['win_money'] ?? 0), 2);
        $txnType = strtolower((string) ($game['txn_type'] ?? 'debit_credit'));
        $provider = (string) ($game['provider_code'] ?? $request->input('provider_code', 'FIVERS'));
        $gameCode = (string) ($game['game_code'] ?? '');
        $roundId = (string) ($game['round_id'] ?? $txnId);

        $delta = match ($txnType) {
            'debit' => -$bet,
            'credit', 'bonus' => $win,
            default => round($win - $bet, 2),
        };

        if ($refund) {
            $delta = round($delta * -1, 2);
        }

        try {
            $balance = DB::transaction(function () use ($user, $historyId, $bet, $win, $delta, $refund, $txnType, $provider, $gameCode, $roundId) {
                $player = User::query()->whereKey($user->id)->lockForUpdate()->first();

                if (!$player) {
                    return null;
                }

                $already = GameHistory::where('user_id', $player->id)
                    ->where('provider_tx_id', $historyId)
                    ->exists();

                if ($already) {
                    return (float) $player->wallet;
                }

                $debits = in_array($txnType, ['debit', 'debit_credit', 'base'], true) || $txnType === '';
                $required = $refund ? max(0, -$delta) : ($debits ? $bet : 0);

                if ($required > 0 && $required > (float) $player->wallet) {
                    return false;
                }

                $heldByRisk = false;

                if (!$refund && $this->manage_risk && $delta > $this->max_risk) {
                    BetRiskLog::create([
                        'email' => $player->email,
                        'status' => 'pending',
                        'amount' => $delta,
                        'provider' => $provider,
                        'game' => $gameCode,
                    ]);
                    $heldByRisk = true;
                } else {
                    if ($delta !== 0.0) {
                        $player->increment('wallet', $delta);
                    }

                    if (!$refund) {
                        $rollover = max(0, (float) $player->rollover - $bet);
                        $player->update(['rollover' => $rollover]);
                    }
                }

                $player->refresh();

                GameHistory::create([
                    'user_id' => $player->id,
                    'amount' => $refund ? -$bet : $bet,
                    'provider' => $provider,
                    'provider_tx_id' => $historyId,
                    'game' => $gameCode,
                    'action' => 'bet',
                    'round_id' => $roundId,
                    'session_token' => $historyId,
                ]);

                if ($win > 0 || (!$refund && $win <= 0)) {
                    GameHistory::create([
                        'user_id' => $player->id,
                        'amount' => $refund ? -$win : ($win > 0 ? $win : $bet),
                        'provider' => $provider,
                        'provider_tx_id' => $historyId . ':result',
                        'game' => $gameCode,
                        'action' => $win > 0 ? 'win' : 'loss',
                        'round_id' => $roundId,
                        'session_token' => $historyId,
                    ]);
                }

                if (!$heldByRisk) {
                    $this->revFivers($player, $refund ? $delta : -$delta);
                }

                return (float) $player->wallet;
            });
        } catch (\Throwable $exception) {
            report($exception);

            return $this->error('ERROR_INTERNAL', 500);
        }

        if ($balance === null) {
            return $this->error('INVALID_USER', 404);
        }

        if ($balance === false) {
            return $this->error('INSUFFICIENT_USER_FUNDS', 400);
        }

        return $this->ok($balance);
    }

    private function gamePayload(Request $request): array
    {
        $gameType = (string) $request->input('game_type', 'slot');
        $payload = $request->input($gameType);

        if (!is_array($payload)) {
            $payload = $request->input('slot', []);
        }

        return is_array($payload) ? $payload : [];
    }

    private function findPlayer($userCode): ?User
    {
        if ($userCode === null || $userCode === '') {
            return null;
        }

        $user = User::query()->find($userCode);

        if (!$user && is_string($userCode) && str_contains($userCode, '@')) {
            $user = User::query()->where('email', $userCode)->first();
        }

        return $user;
    }

    private function credentialsMatch(Request $request): bool
    {
        $secret = (string) $request->input('agent_secret', '');
        $code = (string) $request->input('agent_code', '');

        if ($this->agent_secret === '' || !hash_equals($this->agent_secret, $secret)) {
            return false;
        }

        if ($this->agent_code !== '' && $code !== '' && !hash_equals($this->agent_code, $code)) {
            return false;
        }

        return true;
    }

    private function ok(float $balance)
    {
        return response()->json([
            'msg' => '',
            'balance' => $balance,
            'status' => 1,
            'user_balance' => $balance,
        ]);
    }

    private function error(string $message, int $status)
    {
        return response()->json([
            'msg' => $message,
            'balance' => 0,
            'status' => 0,
            'user_balance' => 0,
        ], $status);
    }
}
