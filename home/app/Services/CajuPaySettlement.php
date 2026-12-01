<?php

namespace App\Services;

use App\Models\Config;
use App\Models\PaymentHistory;
use App\Models\User;
use App\Models\Withdraw;
use App\Models\WithdrawAffiliate;
use App\Traits\AffiliateRewards;
use App\Traits\Gateways\CheckCoupon;
use App\Traits\RolloverSum;
use App\Traits\SendMail;
use App\Traits\SendWebhook;

class CajuPaySettlement
{
    use AffiliateRewards, CheckCoupon, RolloverSum, SendMail, SendWebhook;

    public function credit(PaymentHistory $transaction, float $amount): bool
    {
        if ($transaction->offer_state === 'paid') {
            return false;
        }

        $user = User::where('email', $transaction->user)->first();

        if (!$user) {
            return false;
        }

        $config = Config::first();
        $bonus = 0;
        $rollover = 0;
        $credit = $amount;
        $creditreal = $amount;

        if ($transaction->rollover) {
            $rollData = $this->sumRollover((object) [
                'amount' => $amount,
                'rollover' => $config->rollover ?? 0,
                'bonus_percent' => $config->bonus_percentage ?? 0,
                'user' => $user,
            ]);

            if ($rollData) {
                $bonus += $rollData->bonus;
                $rollover = $rollData->rollover;
            }
        } else {
            $rollover = $amount * ($config->base_rollover ?? 0);
        }

        if ($transaction->coupon) {
            $coupon = $this->payCoupon($transaction);
            $credit += $coupon->amount;

            if ($coupon->type == 'real') {
                $creditreal += $coupon->amount;
            } else {
                $bonus += $coupon->amount;
            }
        }

        $transaction->update([
            'offer_state' => 'paid',
            'credited' => $credit,
        ]);

        if (($config->bonus_type ?? 'bonus') == 'real') {
            $creditreal += $bonus;
            $bonus = 0;
        }

        $this->cpaAffiliate($user, $amount);

        $user->increment('wallet', $creditreal);
        $user->increment('wallet_bonus', $bonus);
        $user->increment('deposit_sum', $amount);
        $user->increment('deposit_sum_code', 1);
        $user->increment('xp', 150);
        $user->increment('rollover', $rollover);
        $user->update([
            'last_deposit' => $amount,
            'anti_bot' => 0,
        ]);

        try {
            $this->sendDepositMail($user, $amount);
            $this->paymentPaidHook($transaction);
        } catch (\Exception $e) {
        }

        return true;
    }

    public function syncPayment(PaymentHistory $transaction): void
    {
        if ($transaction->offer_state === 'paid' || $transaction->provider !== 'cajupay' || blank($transaction->offer_id)) {
            return;
        }

        try {
            $response = app(CajuPayClient::class)->getPayment((string) $transaction->offer_id);
        } catch (\Exception $e) {
            return;
        }

        if (!$response->successful()) {
            return;
        }

        $status = $response->json('status');

        if ($status === 'paid') {
            $this->credit($transaction, (float) $transaction->worth);
        }
    }

    public function markPayoutPaid(object $payload): void
    {
        $record = $this->findPayout($payload);

        if (!$record || (int) $record->status === 1) {
            return;
        }

        $record->status = 1;
        $record->save();

        $user = User::where('email', $record->email)->first();

        try {
            if ($user) {
                $this->sendWithdrawMail($user, $record->amount);
            }
            $this->withdrawPaidHook($record);
        } catch (\Exception $e) {
        }
    }

    public function markPayoutFailed(object $payload): void
    {
        $record = $this->findPayout($payload);

        if (!$record || (int) $record->status === 420) {
            return;
        }

        $user = User::where('email', $record->email)->first();

        if ($user) {
            if ($record instanceof WithdrawAffiliate) {
                $user->increment('referRewards', $record->amount);
            } else {
                $user->increment('wallet', $record->amount);
            }
        }

        $message = $payload->last_error ?? $payload->cancel_message ?? 'Saque não concluído pela CajuPay.';
        $record->status = 420;
        $record->description = mb_substr((string) $message, 0, 1000);
        $record->save();
    }

    private function findPayout(object $payload): Withdraw|WithdrawAffiliate|null
    {
        $ids = array_filter([
            $payload->cajupay_payout_id ?? null,
            $payload->external_ref ?? null,
        ]);

        foreach ($ids as $id) {
            $withdraw = Withdraw::where('transactionId', $id)->first();
            if ($withdraw) {
                return $withdraw;
            }

            $affiliate = WithdrawAffiliate::where('transactionId', $id)->first();
            if ($affiliate) {
                return $affiliate;
            }
        }

        return null;
    }
}
