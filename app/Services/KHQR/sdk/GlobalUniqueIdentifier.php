<?php

namespace App\Services\KHQR\sdk;

use App\Services\KHQR\sdk\EMV;

class GlobalUniqueIdentifier
{
    private string $payload_format_indicator;
    private string $merchant_account_information_individual;
    private int $max_length;

    public function __construct()
    {
        $emv = new EMV();

        $this->payload_format_indicator = $emv->payload_format_indicator;
        $this->merchant_account_information_individual = $emv->merchant_account_information_individual;
        $this->max_length = $emv->invalid_length_bakong_account;
    }

    /**
     * Build Global Unique Identifier output
     */
    public function value(string $bank_account): string
    {
        // Validate type
        if (!is_string($bank_account)) {
            throw new \InvalidArgumentException("Bank account must be a string.");
        }

        // Length validation
        if (strlen($bank_account) > $this->max_length) {
            throw new \InvalidArgumentException(
                "Bank account cannot exceed {$this->max_length} characters. " .
                    "Your input length: " . strlen($bank_account) . " characters."
            );
        }

        // inner length (bank account)
        $bankAccLength = str_pad(strlen($bank_account), 2, "0", STR_PAD_LEFT);

        // inner data = payload + length + account
        $result = "{$this->payload_format_indicator}{$bankAccLength}{$bank_account}";

        // outer length
        $resultLength = str_pad(strlen($result), 2, "0", STR_PAD_LEFT);

        // final output
        return "{$this->merchant_account_information_individual}{$resultLength}{$result}";
    }
}
