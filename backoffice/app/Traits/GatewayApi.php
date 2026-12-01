<?php

namespace App\Traits;

use App\Models\AuditLog;
use Filament\Notifications\Notification;
use App\Models\Gateway;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use App\Traits\SendWebhook;

trait GatewayApi
{
    use SendWebhook;

    public function getGatewayActive($record)
    {
        $gatewayActive = Gateway::where('is_active', true)
            ->orderBy('position', 'asc')
            ->first();

        if ($gatewayActive) {
            $methodName = 'get' . $gatewayActive->gateway_name;

            if (method_exists($this, $methodName)) {
                $this->{$methodName}($record);
            } else {

                Notification::make()
                    ->title('Erro ao efetuar o pagamento')
                    ->body("Erro: " . "Método " . $methodName . " não encontrado.")
                    ->danger()
                    ->send();
            }
        } else {
            Notification::make()
                ->title('Erro')
                ->body("Nenhum gateway ativo encontrado")
                ->danger()
                ->send();
        }
    }

    public function getEzzebank($record)
    {

        $acessToken = $this->getEzzebankAuth();

        $transactionId = Str::uuid();

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $acessToken,
            'Content-Type' => 'application/json',
        ])
            ->post('https://api.ezzebank.com/v2/pix/payment', [
                'amount' => $record->amount,
                'external_id' => (string) $transactionId,
                'creditParty' => [
                    'name' => $record->email,
                    'keyType' => 'CPF',
                    'key' => $record->pix,
                    'taxId' => $record->pix,
                ],
            ]);

        if ($response->successful()) {
            $record->status = 1;

            $record->save();

            try {
                $this->withdrawPaidHook($record);

                AuditLog::create([
                    'user_id' => auth()->user()->id,
                    'user_email' => auth()->user()->email,
                    'user_modified' => $record->email,
                    'message' => 'Saque de R$ ' . $record->amount . ' aprovado',
                    'type' => 'admin',
                ]);
            } catch (\Exception $e) {
            }

            Notification::make()
                ->title('Saque aprovado')
                ->body("Saque de R$ {$record->amount} para {$record->email} aprovado com sucesso.")
                ->success()
                ->send();
        } else {
            $errorData = $response->json();
            $errorMessage = isset($errorData['message']) ? $errorData['message'] : 'Erro desconhecido';

            Notification::make()
                ->title('Erro ao aprovar o pagamento')
                ->body("Erro: " . $errorMessage)
                ->danger()
                ->send();
        }
    }

    public function getBspay($record)
    {
        try {
            $acessToken = $this->getBspayAuth();
            $transactionId = Str::uuid();

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $acessToken,
                'Content-Type' => 'application/json',
            ])->post('https://api.bspay.co/v2/pix/payment', [
                'amount' => $record->amount,
                'description' => 'Withdrawal made to: ' . $record->email,
                'external_id' => (string) $transactionId,
                'creditParty' => [
                    'name' => $record->email,
                    'keyType' => 'CPF',
                    'key' => $record->pix,
                    'taxId' => $record->pix,
                ],
            ]);

            if ($response->successful()) {
                $record->status = 1;
                $record->save();

                try {
                    $this->withdrawPaidHook($record);

                    AuditLog::create([
                        'user_id' => auth()->user()->id,
                        'user_email' => auth()->user()->email,
                        'user_modified' => $record->email,
                        'message' => 'Saque de R$ ' . $record->amount . ' aprovado',
                        'type' => 'admin',
                    ]);
                } catch (\Exception $e) {
                }

                Notification::make()
                    ->title('Pagamento aprovado')
                    ->body("Saque de R$ {$record->amount} para {$record->email} aprovado com sucesso.")
                    ->success()
                    ->send();
            } else {
                $errorData = $response->json();
                $errorBody = json_decode($response->body(), true);
                $errorMessage = !empty($errorBody['message']) ? $errorBody['message'] : $response->body();

                Notification::make()
                    ->title('Erro ao aprovar o pagamento')
                    ->body("Erro: " . $errorMessage)
                    ->danger()
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->title('Erro ao aprovar o pagamento')
                ->body("Erro: " . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function getPrimepag($record)
    {

        $acessToken = $this->getPrimepagAuth();

        $amount = $record->amount * 100;

        $transactionId = Str::uuid();

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $acessToken,
            'Content-Type' => 'application/json'
        ])
            ->post('https://api.primepag.com.br/v1/pix/payments', [
                'idempotent_id' => (string) $transactionId,
                'initiation_type' => 'dict',
                'value_cents' => $amount,
                'pix_key_type' => "cpf",
                'pix_key' => $record->pix,
                'authorized' => true
            ]);

        if ($response->successful()) {
            $record->status = 1;
            $record->save();

            try {
                $this->withdrawPaidHook($record);

                AuditLog::create([
                    'user_id' => auth()->user()->id,
                    'user_email' => auth()->user()->email,
                    'user_modified' => $record->email,
                    'message' => 'Saque de R$ ' . $record->amount . ' aprovado',
                    'type' => 'admin',
                ]);
            } catch (\Exception $e) {
            }

            Notification::make()
                ->title('Pagamento aprovado')
                ->body("Saque de R$ {$record->amount} para {$record->email} aprovado com sucesso.")
                ->success()
                ->send();
        } else {

            Notification::make()
                ->title('Erro ao aprovar o pagamento')
                ->body("Erro: " . $response->body())
                ->danger()
                ->send();
        }
    }

    public function getCajuPay($record)
    {
        $gateway = Gateway::where('gateway_name', 'CajuPay')->first();

        if (!$gateway || blank($gateway->gateway_id) || blank($gateway->gateway_secret)) {
            Notification::make()
                ->title('CajuPay sem credenciais')
                ->body('Preencha a chave e o segredo da API em Configurações → Gateway.')
                ->danger()
                ->send();

            return;
        }

        $amountPay = (float) ($record->amount_paid > 0 ? $record->amount_paid : $record->amount);
        $cents = (int) round($amountPay * 100);

        if ($cents < 200) {
            Notification::make()
                ->title('Valor abaixo do mínimo')
                ->body('O PIX de saída da CajuPay exige pelo menos R$ 2,00.')
                ->danger()
                ->send();

            return;
        }

        $destination = $this->cajuPayPixDestination((string) $record->pix);
        $externalRef = (string) ($record->transactionId ?: $record->id);
        $payload = array_filter([
            'amount_cents' => $cents,
            'currency' => 'BRL',
            'wallet_kind' => 'main',
            'external_ref' => $externalRef,
            'destination' => ['method' => 'dict'],
            'pix_key' => $destination['pix_key'],
            'pix_key_type' => $destination['pix_key_type'],
            'key_owner_document' => $destination['key_owner_document'] ?? null,
        ], fn ($value) => $value !== null);

        $response = Http::withHeaders([
            'X-API-Key' => $gateway->gateway_id,
            'X-API-Secret' => $gateway->gateway_secret,
            'Idempotency-Key' => $externalRef,
            'Accept' => 'application/json',
        ])->timeout(30)->post('https://api.cajupay.com.br/api/payouts', $payload);

        if ($response->successful()) {
            $record->transactionId = $response->json('payout_id') ?: $externalRef;
            $record->status = 1;
            $record->save();

            try {
                $this->withdrawPaidHook($record);

                AuditLog::create([
                    'user_id' => auth()->user()->id,
                    'user_email' => auth()->user()->email,
                    'user_modified' => $record->email,
                    'message' => 'Saque de R$ ' . $record->amount . ' enviado pela CajuPay',
                    'type' => 'admin',
                ]);
            } catch (\Exception $e) {
            }

            Notification::make()
                ->title('Saque enviado')
                ->body("PIX de R$ {$record->amount} para {$record->email} enviado à CajuPay.")
                ->success()
                ->send();

            return;
        }

        $error = $response->json();
        $message = is_array($error)
            ? ($error['user_message'] ?? $error['message'] ?? $error['error'] ?? 'A CajuPay recusou o saque.')
            : 'A CajuPay recusou o saque.';

        Notification::make()
            ->title('Erro ao aprovar o pagamento')
            ->body($message)
            ->danger()
            ->send();
    }

    private function cajuPayPixDestination(string $pix): array
    {
        $pix = trim($pix);
        $digits = preg_replace('/\D/', '', $pix) ?? '';

        if (str_contains($pix, '@')) {
            return ['pix_key' => $pix, 'pix_key_type' => 'email'];
        }

        if (strlen($digits) === 11) {
            return ['pix_key' => $digits, 'pix_key_type' => 'cpf'];
        }

        if (strlen($digits) === 14) {
            return ['pix_key' => $digits, 'pix_key_type' => 'cnpj'];
        }

        if (str_starts_with($pix, '+') || strlen($digits) >= 12) {
            return ['pix_key' => '+' . $digits, 'pix_key_type' => 'phone'];
        }

        return ['pix_key' => $pix, 'pix_key_type' => 'evp'];
    }

    // GatewayAuth

    public function getBspayAuth()
    {

        $bspayAuth = Gateway::where('gateway_name', 'Bspay')->first();

        $bspayString = $bspayAuth->gateway_id . ':' . $bspayAuth->gateway_secret;

        $bspayBase64 = base64_encode($bspayString);

        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . $bspayBase64,
        ])->asForm()->post('https://api.bspay.co/v2/oauth/token', [
            'grant_type' => 'client_credentials',
        ]);

        if ($response->successful()) {

            $data = $response->json();
            return $data['access_token'];
        } else {
            $errorData = $response->json();
            $errorMessage = isset($errorData['message']) ? $errorData['message'] : 'Erro desconhecido';

            Notification::make()
                ->title('Erro')
                ->body("Erro ao obter o token: " . $errorMessage)
                ->danger()
                ->send();

            return;
        }
    }

    public function getPrimepagAuth()
    {

        $primepagAuth = Gateway::where('gateway_name', 'Primepag')->first();

        $primeString = $primepagAuth->gateway_id . ':' . $primepagAuth->gateway_secret;

        $primeBase64 = base64_encode($primeString);

        $response = Http::withHeaders([
            'Authorization' => 'BASIC ' . $primeBase64,
        ])->asForm()->post('https://api.primepag.com.br/auth/generate_token', [
            'grant_type' => 'client_credentials',
        ]);

        if ($response->successful()) {

            $data = $response->json();
            return $data['access_token'];
        } else {
            $errorData = $response->json();
            $errorMessage = isset($errorData['message']) ? $errorData['message'] : 'Erro desconhecido';

            Notification::make()
                ->title('Erro')
                ->body("Erro ao obter o token: " . $errorMessage)
                ->danger()
                ->send();

            return;
        }
    }

    public function getEzzebankAuth()
    {

        $ezzebankAuth = Gateway::where('gateway_name', 'Ezzebank')->first();

        $ezzeString = $ezzebankAuth->gateway_id . ':' . $ezzebankAuth->gateway_secret;

        $ezzebankBase64 = base64_encode($ezzeString);

        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . $ezzebankBase64,
        ])->asForm()->post('https://api.ezzebank.com/v2/oauth/token', [
            'grant_type' => 'client_credentials',
        ]);

        if ($response->successful()) {

            $data = $response->json();
            return $data['access_token'];
        } else {

            $errorData = $response->json();
            $errorMessage = isset($errorData['message']) ? $errorData['message'] : 'Erro desconhecido';

            Notification::make()
                ->title('Erro')
                ->body("Erro ao obter o token: " . $errorMessage)
                ->danger()
                ->send();

            return;
        }
    }
}
