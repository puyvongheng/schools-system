<?php

namespace App\Services\KHQR\sdk;

use App\Services\KHQR\sdk\EMV;

class MerchantCity
{
    private string $merchant_city_tag;
    private int $max_length;

    public function __construct()
    {
        $emv = new EMV();

        $this->merchant_city_tag = $emv->merchant_city;
        $this->max_length       = $emv->invalid_length_merchant_city;
    }

    /**
     * Generate merchant city field
     *
     * @param string $merchant_city
     * @return string
     * @throws \Exception
     */
    public function value(string $merchant_city): string
    {
        // City cannot be empty
        if (trim($merchant_city) === '') {
            throw new \Exception("Merchant city cannot be empty.");
        }

        $length = strlen($merchant_city);

        // Max length validation
        if ($length > $this->max_length) {
            throw new \Exception(
                "Merchant City cannot exceed {$this->max_length} characters. " .
                    "Your input length: {$length} characters."
            );
        }

        // Length must be 2 digits
        $lengthStr = str_pad($length, 2, "0", STR_PAD_LEFT);

        return $this->merchant_city_tag . $lengthStr . $merchant_city;
    }
}
