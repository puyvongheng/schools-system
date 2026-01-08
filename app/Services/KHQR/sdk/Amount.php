<?php

namespace App\Services\KHQR\sdk;

use App\Services\KHQR\sdk\EMV;

class Amount
{
    private string $transaction_amount;
    private int $max_length;

    public function __construct()
    {
        $emv = new EMV();

        $this->transaction_amount = $emv->transaction_amount;
        $this->max_length = $emv->invalid_length_amount;
    }

    /**
     * Convert amount into EMV format
     */
    public function value($amount): string
    {
        if (!is_numeric($amount)) {
            throw new \Exception("Amount must be numeric.");
        }

        // Convert to float
        $amountFloat = floatval($amount);

        // Format to 2 decimals (same as JS)
        $amountStr = number_format($amountFloat, 2, '.', '');

        // Remove trailing .00 / .0
        $amountStr = rtrim(rtrim($amountStr, '0'), '.');

        // Length validation (amount length + 2)
        $lengthOfAmount = strlen($amountStr) + 2;

        if ($lengthOfAmount > $this->max_length) {
            throw new \Exception(
                "Formatted Amount exceeds maximum length of {$this->max_length} characters. " .
                    "Your input length: {$lengthOfAmount}."
            );
        }

        // Pad to 11 digits like JS (padStart)
        $padded = str_pad($amountStr, 11, "0", STR_PAD_LEFT);

        // Length must be 2 digits
        $lengthStr = str_pad(strlen($padded), 2, "0", STR_PAD_LEFT);

        return "{$this->transaction_amount}{$lengthStr}{$padded}";
    }
}
