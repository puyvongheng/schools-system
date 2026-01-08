<?php

namespace App\Services\Payment\Gateways;

use Illuminate\Support\Facades\Http;

class ABAPaywayGateway
{
    public function charge(float $amount, array $info)
    {
        $response = Http::post(env('ABA_PAYWAY_URL'), [
            'tran_id' => uniqid('aba_'),
            'amount' => $amount,
            'firstname' => $info['firstname'],
            'lastname' => $info['lastname'],
            'email' => $info['email'],
            'phone' => $info['phone'],
            'payment_option' => 'cards',
        ]);

        return $response->json();
    }

    public function refund($transactionId, float $amount)
    {
        return Http::post(env('ABA_REFUND_URL'), [
            'tran_id' => $transactionId,
            'amount'  => $amount
        ])->json();
    }
}
