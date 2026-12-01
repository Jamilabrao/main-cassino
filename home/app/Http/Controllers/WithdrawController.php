<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Config;
use App\Models\Gateway;
use App\Models\Withdraw;
use App\Models\WithdrawAffiliate;
use Illuminate\Http\Request;
use App\Traits\Gateways\{BspayApi, CajuPayApi, EzzebankApi, PrimepagApi};
use App\Traits\SendMail;
use App\Traits\SendWebhook;
use Illuminate\Support\Str;

class WithdrawController extends Controller
{
    use BspayApi, CajuPayApi, EzzebankApi, PrimepagApi, SendMail, SendWebhook;

    public function withdraw(Request $request)
    {
        try {
            $config   = Config::first();
            $user     = auth()->user();
            $amount   = $request->amount / 100;

            if ($user->user_demo) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.withdraw-demo')
                ], 400);
            }

            if (!isset($user->cpf)) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.no-registered-cpf')
                ], 400);
            }

            if ($user->wallet < $amount) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.withdraw-no-funds')
                ], 400);
            }

            if ($amount < $config->minimosaque) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.withdraw-min-value') . $config->minimosaque
                ], 400);
            }

            if ($amount > $config->maxsaque) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.withdraw-max-value') . $config->maxsaque
                ], 400);
            }

            if ($user->rollover > 0.0) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.withdraw-rollover')
                ], 400);
            }

            $document = $user->cpf;

            $transactionId = Str::uuid();

            $withdrawInfo = (object) [
                'user'     => $user,
                'amount'   => $amount,
                'document' => $document,
                'pix'      => $document,
                'status'   => 16,
                'transactionId' => $transactionId
            ];

            $last24h = Carbon::now()->subDay();
            $recentWithdraws = Withdraw::where('date', '>=', $last24h)
                ->where('email', '=', $user->email)
                ->count();

            if ($recentWithdraws >= $config->daily_limit_whitdrawal) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.withdraw-daily-limit')
                ], 400);
            }

            if ($config->tax_active) {
                $amount_tax = $amount * (100 - $config->tax_withdraw) / 100;
                $withdrawInfo->amount_tax = $amount_tax;
                $withdrawInfo->tax = $config->tax_withdraw;
            } else {
                $withdrawInfo->tax = 0;
                $withdrawInfo->amount_tax = 0;
            }

            if ($config->auto_withdraw && $amount <= $config->maxauto_withdraw) {
                $dailyWithdrawPaid = Withdraw::where('status', 1)
                    ->where('date', '>=', Carbon::now()->subDay())
                    ->sum('amount');

                if ($dailyWithdrawPaid + $amount < $config->daily_max_auto_withdraw) {
                    $gatewayActive = Gateway::where('is_active', true)
                        ->orderBy('position', 'asc')
                        ->first();

                    if ($gatewayActive) {
                        $methodName = 'withdraw' . $gatewayActive->gateway_name;

                        if (method_exists($this, $methodName)) {
                            $this->{$methodName}($withdrawInfo);
                        }
                    }
                } else {
                    $this->createWithdraw($withdrawInfo);
                }
            } else {
                $this->createWithdraw($withdrawInfo);
            }

            return response()->json([
                'success' => true,
                'message' => __('back.gateway.withdraw-success')
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'success'  => false,
                'message' => __('back.gateway.exception')
            ], 400);
        }
    }

    public function createWithdraw($withdrawInfo)
    {
        $user = $withdrawInfo->user;
        $amount = $withdrawInfo->amount;
        $document = $withdrawInfo->pix;
        $transactionId = $withdrawInfo->transactionId;

        $user->decrement('wallet', $amount);

        Withdraw::create([
            'email'  => $user->email,
            'amount' => $amount,
            'pix'    => $document,
            'status' => 16,
            'transactionId' => $transactionId
        ]);
    }

    public function withdrawAffiliate(Request $request)
    {
        try {
            $config   = Config::first();
            $user     = auth()->user();
            $amount   = $request->amount / 100;

            if (!isset($user->cpf)) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.no-registered-cpf')
                ], 400);
            }

            if ($user->referRewards < $amount) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.withdraw-no-funds')
                ], 400);
            }

            if ($amount < $config->w_min_affiliate) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.withdraw-min-value') . $config->w_min_affiliate
                ], 400);
            }

            if ($amount > $config->w_max_affiliate) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.withdraw-min-value') . $config->w_max_affiliate
                ], 400);
            }

            $last24h = Carbon::now()->subDay();
            $recentWithdraws = WithdrawAffiliate::where('date', '>=', $last24h)
                ->where('email', '=', $user->email)
                ->count();

            if ($recentWithdraws >= $config->dl_affiliate) {
                return response()->json([
                    'success'  => false,
                    'message' => __('back.gateway.withdraw-daily-limit')
                ], 400);
            }

            $user->decrement('referRewards', $amount);

            WithdrawAffiliate::create([
                'email'  => $user->email,
                'amount' => $amount,
                'pix'    => $user->cpf,
                'status' => 16
            ]);

            return response()->json([
                'success' => true,
                'message' => __('back.gateway.withdraw-success')
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('back.gateway.withdraw-error')
            ], 400);
        }
    }

    public function listWithdrawals(Request $request)
    {
        $request->validate([
            'page'     => ['sometimes', 'integer'],
            'per_page' => ['sometimes', 'integer', 'max:50'],
        ]);

        $withdraws = Withdraw::query()
            ->select('status', 'amount', 'date', 'description')
            ->where('email', auth()->user()->email)
            ->orderBy('date', 'DESC')
            ->paginate(
                page: $request->page,
                perPage: $request->per_page
            );

        foreach ($withdraws->items() as $withdraw) {
            $withdraw->status = match ($withdraw->status) {
                16 => 'pending',
                420 => 'denied',
                default => 'approved',
            };

            $withdraw->value = $withdraw->amount * 100;
            $withdraw->created_at = $withdraw->date;
            $withdraw->status_detail = $withdraw->description;

            $withdraw->created_at = Carbon::parse($withdraw->created_at, "UTC")
                ->setTimezone('America/Sao_Paulo')
                ->toDateTimeString();
        }

        return $withdraws;
    }
}
