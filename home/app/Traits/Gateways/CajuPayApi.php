<?php

namespace App\Traits\Gateways;

use App\Models\Config;
use App\Models\User;
use App\Models\Withdraw;
use App\Services\CajuPayClient;
use App\Support\PixKey;

trait CajuPayApi
{
    public function getCajuPay($request)
    {
        $user = auth()->user();
        $amount = $request->credit_amount / 100;
        $document = preg_replace('/\D/', '', (string) $request->document);
        $cents = (int) round($amount * 100);

        if ($cents < 200) {
            return response()->json([
                'success' => false,
                'message' => 'O valor mínimo do PIX é R$ 2,00.',
            ], 400);
        }

        $coupon = null;
        if ($request->coupon_code) {
            $coupon = $this->checkCoupon($request->coupon_code, $amount, $user->email);
        }

        $checkout = rtrim((string) Config::query()->value('websiteurl'), '/');
        if (!str_starts_with($checkout, 'https://')) {
            return response()->json([
                'success' => false,
                'message' => 'O site precisa de um endereço HTTPS para gerar o PIX.',
            ], 400);
        }

        $phone = $this->cajuPayPhone($user);
        $consumer = [
            'name' => $user->name ?: $user->email,
            'email' => $user->email,
            'document' => $document,
        ];
        if ($phone) {
            $consumer['phone'] = $phone;
        }

        try {
            $response = app(CajuPayClient::class)->createPix([
                'amount_cents' => $cents,
                'currency' => 'BRL',
                'description' => 'Depósito ' . $user->email,
                'customer_ref' => (string) $user->id,
                'partner_checkout_url' => $checkout . '/user/wallet',
                'consumer' => $consumer,
            ], CajuPayClient::newIdempotencyKey());
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'CajuPay ainda não está configurada no admin.',
            ], 400);
        }

        if (!$response->successful()) {
            return response()->json([
                'success' => false,
                'message' => app(CajuPayClient::class)->errorMessage($response),
            ], 400);
        }

        $data = $response->json();
        $paymentCode = $data['pix_copy_paste'] ?? null;
        $paymentId = $data['payment_id'] ?? null;

        if (!$paymentCode || !$paymentId) {
            return response()->json([
                'success' => false,
                'message' => 'A CajuPay não devolveu o código PIX.',
            ], 400);
        }

        $registerPayment = \App\Models\PaymentHistory::create([
            'user' => $user->email,
            'bonus' => $request->bonus,
            'offer_id' => $paymentId,
            'offer_state' => 'pending',
            'worth' => $amount,
            'type' => 'pix',
            'provider' => 'cajupay',
            'rollover' => $request->accept_bonus,
            'coupon' => $coupon,
        ]);

        try {
            $this->paymentHook($registerPayment);
        } catch (\Exception $e) {
        }

        return response()->json([
            'payment_link' => $paymentCode,
            'qr_code' => 'https://quickchart.io/qr?size=400&text=' . rawurlencode($paymentCode),
            'value' => $amount,
            'br_code' => $paymentCode,
            'deposit_id' => $registerPayment->id,
        ], 200);
    }

    public function withdrawCajuPay($withdrawInfo)
    {
        $user = $withdrawInfo->user;
        $amountTotal = $withdrawInfo->amount;
        $amountPay = $withdrawInfo->amount_tax ?: $amountTotal;
        $transactionId = (string) $withdrawInfo->transactionId;
        $cents = (int) round($amountPay * 100);

        try {
            if ($cents < 200) {
                throw new \RuntimeException('Valor abaixo do mínimo.');
            }

            $destination = PixKey::destination((string) $withdrawInfo->pix, (string) $withdrawInfo->document);
            $payload = array_filter([
                'amount_cents' => $cents,
                'currency' => 'BRL',
                'wallet_kind' => 'main',
                'external_ref' => $transactionId,
                'destination' => ['method' => 'dict'],
                'pix_key' => $destination['pix_key'],
                'pix_key_type' => $destination['pix_key_type'],
                'key_owner_document' => $destination['key_owner_document'] ?? null,
            ], fn ($value) => $value !== null);

            $response = app(CajuPayClient::class)->createPayout($payload, $transactionId);

            if (!$response->successful()) {
                throw new \RuntimeException(app(CajuPayClient::class)->errorMessage($response));
            }

            $payoutId = $response->json('payout_id') ?: $transactionId;
            $user->decrement('wallet', $amountTotal);

            $registerWithdraw = Withdraw::create([
                'email' => $user->email,
                'amount' => $amountTotal,
                'pix' => $withdrawInfo->pix,
                'status' => 1,
                'transactionId' => $payoutId,
                'amount_paid' => $amountPay,
                'auto_withdraw' => 1,
            ]);

            try {
                $this->sendWithdrawMail($user, $amountTotal);
                $this->withdrawPaidHook($registerWithdraw);
            } catch (\Exception $e) {
            }
        } catch (\Exception $e) {
            $user->decrement('wallet', $amountTotal);

            Withdraw::create([
                'email' => $user->email,
                'amount' => $amountTotal,
                'pix' => $withdrawInfo->pix,
                'status' => 16,
                'transactionId' => $transactionId,
                'description' => mb_substr($e->getMessage(), 0, 1000),
            ]);
        }
    }

    private function cajuPayPhone(User $user): ?string
    {
        $phone = preg_replace('/\D/', '', (string) $user->phone) ?? '';
        $ddi = preg_replace('/\D/', '', (string) ($user->ddi ?: '55')) ?? '55';

        if ($phone === '') {
            return null;
        }

        return '+' . $ddi . $phone;
    }
}
