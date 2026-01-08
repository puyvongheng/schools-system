<?php

namespace App\Services\KHQR\sdk;

use App\Services\KHQR\sdk\EMV;

class MerchantName
{
    private string $merchant_name_tag;
    private int $max_length;

    public function __construct()
    {
        $emv = new EMV();

        $this->merchant_name_tag = $emv->merchant_name;
        $this->max_length        = $emv->invalid_length_merchant_name;
    }

    /**
     * Generate Merchant Name field
     *
     * @param string $merchant_name
     * @return string
     * @throws \Exception
     */
    public function value(string $merchant_name): string
    {
        if (trim($merchant_name) === '') {
            throw new \Exception("Merchant Name cannot be empty.");
        }

        $length = strlen($merchant_name);

        if ($length > $this->max_length) {
            throw new \Exception(
                "Merchant Name cannot exceed {$this->max_length} characters. " .
                    "Your input length: {$length} characters."
            );
        }

        // Length must be 2 digits
        $lengthStr = str_pad($length, 2, "0", STR_PAD_LEFT);

        return $this->merchant_name_tag . $lengthStr . $merchant_name;
    }
}
