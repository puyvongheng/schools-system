<?php

namespace App\Services\Payment;

use App\Services\Payment\Gateways\StripeGateway;
use App\Services\Payment\Gateways\PayPalGateway;
use App\Services\Payment\Gateways\ABAPaywayGateway;
use App\Services\Payment\Gateways\VisaMasterGateway;

class PaymentService
{
    protected $gateway;

    public function use(string $gatewayName): static
    {
        switch ($gatewayName) {
            case 'stripe':
                $this->gateway = new StripeGateway();
                break;

            case 'paypal':
                $this->gateway = new PayPalGateway();
                break;

            case 'aba':
                $this->gateway = new ABAPaywayGateway();
                break;

            case 'visa':
            case 'master':
            case 'jcb':
                $this->gateway = new VisaMasterGateway();
                break;

            default:
                throw new \Exception("Unknown payment gateway: $gatewayName");
        }

        return $this;
    }

    public function charge(float $amount, array $info)
    {
        return $this->gateway->charge($amount, $info);
    }

    public function refund(string $transactionId, float $amount)
    {
        return $this->gateway->refund($transactionId, $amount);
    }
}
