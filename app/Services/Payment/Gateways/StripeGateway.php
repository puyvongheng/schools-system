<?php

namespace App\Services\Payment\Gateways;

use Stripe\Stripe;
use Stripe\PaymentIntent;

class StripeGateway
{
    public function __construct()
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));
    }

    public function charge(float $amount, array $info)
    {
        $intent = PaymentIntent::create([
            'amount' => $amount * 100,
            'currency' => 'usd',
            'payment_method' => $info['payment_method_id'],
            'confirm' => true,
        ]);

        return $intent;
    }

    public function refund(string $id, float $amount)
    {
        return \Stripe\Refund::create([
            'payment_intent' => $id,
            'amount' => $amount * 100,
        ]);
    }
}
