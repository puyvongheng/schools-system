<?php

namespace App\Services\KHQR\sdk;

class CRC
{
    private string $crcTag = "63";
    private string $defaultCrcTag = "6304";

    public function __construct() {}

    /**
     * Calculate CRC-16 (CRC-CCITT, initial 0xFFFF, poly 0x1021)
     */
    public function calculate_crc16(string $data): int
    {
        $crc = 0xFFFF;
        $polynomial = 0x1021;

        $bytes = unpack('C*', $data);

        foreach ($bytes as $byte) {
            $crc ^= ($byte << 8);

            for ($i = 0; $i < 8; $i++) {
                if ($crc & 0x8000) {
                    $crc = (($crc << 1) ^ $polynomial) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return $crc;
    }

    /**
     * Generate CRC HEX string (4 chars)
     */
    public function crc16_hex(string $data): string
    {
        return strtoupper(str_pad(
            dechex($this->calculate_crc16($data)),
            4,
            "0",
            STR_PAD_LEFT
        ));
    }

    /**
     * Final CRC field builder
     */
    public function value(string $data): string
    {
        $crcHex = $this->crc16_hex($data . $this->defaultCrcTag);
        $length = str_pad(strlen($crcHex), 2, "0", STR_PAD_LEFT);

        return $this->crcTag . $length . $crcHex;
    }
}
