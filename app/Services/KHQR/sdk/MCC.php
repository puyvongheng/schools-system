<?php

namespace App\Services\KHQR\sdk;

use App\Services\KHQR\sdk\EMV;

class MCC
{
    private string $merchant_category_code_tag;
    private string $default_merchant_category_code;

    public function __construct()
    {
        $emv = new EMV();

        $this->merchant_category_code_tag = $emv->merchant_category_code;
        $this->default_merchant_category_code = $emv->default_merchant_category_code;
    }

    /**
     * Generate MCC field value (same as JS version)
     *
     * @param string|null $category_code
     * @return string
     * @throws \Exception
     */
    public function value(string $category_code = null): string
    {
        // Use default MCC if null
        if ($category_code === null || $category_code === '') {
            $category_code = $this->default_merchant_category_code;
        }

        // Validate numeric + at least 4 digits
        if (!ctype_digit($category_code) || strlen($category_code) < 4) {
            throw new \Exception("Category code must be a numeric string with at least 4 digits.");
        }

        // Length must be 2 digits
        $length = str_pad(strlen($category_code), 2, "0", STR_PAD_LEFT);

        return $this->merchant_category_code_tag . $length . $category_code;
    }
}
