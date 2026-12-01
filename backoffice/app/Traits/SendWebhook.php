<?php

namespace App\Traits;

use App\Models\Webhook;
use Illuminate\Support\Facades\Http;

trait SendWebhook
{
    public function withdrawPaidHook($transaction)
    {
        try {
            $status = $this->getStatus($transaction->status);

            $data = [
                'email' => $transaction->email,
                'status' => $status,
                'amount' => $transaction->amount
            ];

            $link = $this->getHookUrl('withdraw_paid');

            $header = [
                'Content-Type' => 'application/json'
            ];

            Http::withheaders($header)->post($link, $data);
        } catch (\Exception $e) {
        }
    }

    public function getStatus($code)
    {
        if ($code == 16) {
            return 'Pendente';
        }

        if ($code == 1) {
            return 'Aprovado';
        }

        if ($code == 420) {
            return 'Declined';
        }
    }

    public function getHookUrl($method)
    {
        try {
            $webhook = Webhook::first();

            if ($method == 'withdraw_paid') {
                return $webhook->withdraw_paid;
            }
        } catch (\Exception $e) {
        }
    }
}
