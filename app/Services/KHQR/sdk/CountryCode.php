<?php

namespace App\Services\KHQR\sdk;

use App\Services\KHQR\sdk\EMV;

class CountryCode
{
    private string $country_code_tag;
    private string $default_country_code;

    public function __construct()
    {
        $emv = new EMV();

        $this->country_code_tag = $emv->country_code;
        $this->default_country_code = $emv->default_country_code;
    }

    /**
     * Generate formatted country code (tag + length + value)
     */
    public function value(?string $country_code = null): string
    {
        // Use default if not provided
        if (!$country_code) {
            $country_code = $this->default_country_code;
        }

        // Length must be 2 digits
        $length = str_pad(strlen($country_code), 2, "0", STR_PAD_LEFT);

        return "{$this->country_code_tag}{$length}{$country_code}";
    }
}

