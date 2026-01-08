<?php

namespace App\Services\KHQR\sdk;

use App\Services\KHQR\sdk\EMV;

class TransactionCurrency
{
    private string $transaction_currency_tag;
    private string $currency_usd;
    private string $currency_khr;

    public function __construct()
    {
        $emv = new EMV();

        $this->transaction_currency_tag = $emv->transaction_currency;
        $this->currency_usd             = $emv->transaction_currency_usd;
        $this->currency_khr             = $emv->transaction_currency_khr;
    }

    /**
     * Generate formatted transaction currency field
     *
     * @param string $currency  ("USD" or "KHR")
     */
    public function value(string $currency): string
    {
        if (!$currency) {
            throw new \Exception("Currency is required.");
        }

        $currency = strtoupper($currency);

        // Determine currency code
        if ($currency === "USD") {
            $currencyValue = $this->currency_usd;
        } elseif ($currency === "KHR") {
            $currencyValue = $this->currency_khr;
        } else {
            throw new \Exception(
                "Invalid currency code '{$currency}'. Supported codes are 'USD' and 'KHR'."
            );
        }

        // Format length (2 digits)
        $length = str_pad(strlen($currencyValue), 2, "0", STR_PAD_LEFT);

        return $this->transaction_currency_tag . $length . $currencyValue;
    }
}
