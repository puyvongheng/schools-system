<?php

namespace App\Services\KHQR\sdk;

use App\Services\KHQR\sdk\EMV;

class AdditionalDataField
{
    private string $additional_data_tag;
    private string $store_label_tag;
    private string $mobile_number_tag;
    private string $bill_number_tag;
    private string $terminal_label_tag;

    private int $store_label_length;
    private int $mobile_number_length;
    private int $bill_number_length;
    private int $terminal_label_length;

    public function __construct()
    {
        $emv = new EMV();

        $this->additional_data_tag = $emv->addtion_data_tag;
        $this->store_label_tag = $emv->store_label;
        $this->mobile_number_tag = $emv->addition_data_field_mobile_number;
        $this->bill_number_tag = $emv->billnumber_tag;
        $this->terminal_label_tag = $emv->terminal_label;

        $this->store_label_length = $emv->invalid_length_store_label;
        $this->mobile_number_length = $emv->invalid_length_mobile_number;
        $this->bill_number_length = $emv->invalid_length_bill_number;
        $this->terminal_label_length = $emv->invalid_length_terminal_label;
    }

    /**
     * Format tag + length + value
     */
    private function formatValue(string $tag, string $value): string
    {
        $length = str_pad(strlen($value), 2, "0", STR_PAD_LEFT);
        return $tag . $length . $value;
    }

    /**
     * Validate length
     */
    private function validateLength(string $value, int $max, string $fieldName)
    {
        if (strlen($value) > $max) {
            throw new \Exception("$fieldName cannot exceed $max characters. "
                . "Your input length: " . strlen($value));
        }
    }

    public function storeLabelValue(string $label): string
    {
        $this->validateLength($label, $this->store_label_length, "Store label");
        return $this->formatValue($this->store_label_tag, $label);
    }

    public function phoneNumberValue(string $phone): string
    {
        $this->validateLength($phone, $this->mobile_number_length, "Phone number");
        return $this->formatValue($this->mobile_number_tag, $phone);
    }

    public function billNumberValue(string $bill): string
    {
        $this->validateLength($bill, $this->bill_number_length, "Bill number");
        return $this->formatValue($this->bill_number_tag, $bill);
    }

    public function terminalLabelValue(string $terminal): string
    {
        $this->validateLength($terminal, $this->terminal_label_length, "Terminal label");
        return $this->formatValue($this->terminal_label_tag, $terminal);
    }

    /**
     * Build final 62 tag
     */
    public function value(
        string $store_label,
        string $phone_number,
        string $bill_number,
        string $terminal_label
    ): string {
        $combined =
            $this->billNumberValue($bill_number)
            . $this->phoneNumberValue($phone_number)
            . $this->storeLabelValue($store_label)
            . $this->terminalLabelValue($terminal_label);

        $length = str_pad(strlen($combined), 2, "0", STR_PAD_LEFT);

        return $this->additional_data_tag . $length . $combined;
    }
}
