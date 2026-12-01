<?php

namespace App\Services;

use App\Models\Gateway;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CajuPayClient
{
    public const BASE = 'https://api.cajupay.com.br';

    public function credentials(): ?Gateway
    {
        $gateway = Gateway::query()->where('gateway_name', 'CajuPay')->first();

        if (!$gateway || blank($gateway->gateway_id) || blank($gateway->gateway_secret)) {
            return null;
        }

        return $gateway;
    }

    public function createPix(array $body, string $idempotencyKey): Response
    {
        return $this->send('POST', '/api/payments/pix', $body, $idempotencyKey);
    }

    public function createPayout(array $body, string $idempotencyKey): Response
    {
        return $this->send('POST', '/api/payouts', $body, $idempotencyKey);
    }

    public function getPayment(string $paymentId): Response
    {
        return $this->send('GET', '/api/payments/' . $paymentId);
    }

    public function errorMessage(Response $response): string
    {
        $data = $response->json();

        if (is_array($data)) {
            return (string) ($data['user_message'] ?? $data['message'] ?? $data['error'] ?? 'A CajuPay recusou a operação.');
        }

        return 'A CajuPay recusou a operação.';
    }

    private function send(string $method, string $path, array $body = [], ?string $idempotencyKey = null): Response
    {
        $gateway = $this->credentials();

        if (!$gateway) {
            throw new \RuntimeException('CajuPay sem chave de API.');
        }

        $headers = [
            'X-API-Key' => $gateway->gateway_id,
            'X-API-Secret' => $gateway->gateway_secret,
            'Accept' => 'application/json',
        ];

        if ($idempotencyKey) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        $request = Http::withHeaders($headers)
            ->timeout(30)
            ->acceptJson();

        if ($method === 'GET') {
            return $request->get(self::BASE . $path);
        }

        return $request->withHeaders(['Content-Type' => 'application/json'])
            ->send($method, self::BASE . $path, ['json' => $body]);
    }

    public static function newIdempotencyKey(): string
    {
        return (string) Str::uuid();
    }
}
