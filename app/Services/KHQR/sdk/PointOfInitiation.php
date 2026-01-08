<?php

namespace App\Services\KHQR\sdk;

use App\Services\KHQR\sdk\EMV;

class PointOfInitiation
{
    private string $dynamic_qr;
    private string $static_qr;

    public function __construct()
    {
        $emv = new EMV();

        $this->dynamic_qr = $emv->default_dynamic_qr;
        $this->static_qr  = $emv->default_static_qr;
    }

    /**
     * Return dynamic QR code string
     */
    public function dynamic(): string
    {
        return $this->dynamic_qr;
    }

    /**
     * Return static QR code string
     */
    public function static(): string
    {
        return $this->static_qr;
    }
}
