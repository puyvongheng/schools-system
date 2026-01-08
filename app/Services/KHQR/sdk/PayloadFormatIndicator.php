<?php

namespace App\Services\KHQR\sdk;

use App\Services\KHQR\sdk\EMV;

class PayloadFormatIndicator
{
    private string $payload_format_indicator;
    private string $default_payload_format_indicator;

    public function __construct()
    {
        $emv = new EMV();

        $this->payload_format_indicator = $emv->payload_format_indicator;
        $this->default_payload_format_indicator = $emv->default_payload_format_indicator;
    }

    /**
     * Return formatted payload format indicator
     *
     * @return string
     */
    public function value(): string
    {
        $length = str_pad(
            strlen($this->default_payload_format_indicator),
            2,
            "0",
            STR_PAD_LEFT
        );

        return $this->payload_format_indicator .
            $length .
            $this->default_payload_format_indicator;
    }
}
