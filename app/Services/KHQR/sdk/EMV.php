<?php

namespace App\Services\KHQR\sdk;

class EMV
{
    public string $default_dynamic_qr = '010212';

    public string $default_static_qr = '010211';

    // Currency Codes
    public string $transaction_currency_usd = '840';

    public string $transaction_currency_khr = '116';

    public string $transaction_currency = '53';

    // Payload and Point of Initiation
    public string $payload_format_indicator = '00';

    public string $default_payload_format_indicator = '01';

    public string $point_of_initiation_method = '01';

    // Merchant Information
    public string $merchant_name = '59';

    public string $merchant_city = '60';

    public string $default_merchant_city = 'Phnom Penh';

    public string $merchant_category_code = '52';

    public string $default_merchant_category_code = '5999';

    // QR Code Identifiers
    public string $static_qr = '11';

    public string $dynamic_qr = '12';

    public string $merchant_account_information_individual = '29';

    public string $merchant_account_information_merchant = '30';

    // Transaction Details
    public string $transaction_amount = '54';

    public string $default_transaction_amount = '0';

    public string $country_code = '58';

    public string $default_country_code = 'KH';

    // Additional Data Tags
    public string $addtion_data_tag = '62';

    public string $billnumber_tag = '01';

    public string $addition_data_field_mobile_number = '02';

    public string $store_label = '03';

    public string $terminal_label = '07';

    public string $purpose_of_transaction = '08';

    public string $timestamp_tag = '99';

    public string $merchant_information_language_template = '64';

    // Language Preferences
    public string $language_perference = '00';

    public string $merchant_name_alternative_language = '01';

    public string $merchant_city_alternative_language = '02';

    // UnionPay Specific
    public string $unionpay_merchant_account = '15';

    // CRC Tag
    public string $crc = '63';

    public string $crc_length = '04';

    public string $default_crc_tag = '6304';

    // Invalid Length Constraints
    public int $invalid_length_khqr = 2;

    public int $invalid_length_merchant_name = 25;

    public int $invalid_length_bakong_account = 32;

    public int $invalid_length_amount = 13;

    public int $invalid_length_country_code = 3;

    public int $invalid_length_merchant_category_code = 4;

    public int $invalid_length_merchant_city = 15;

    public int $invalid_length_timestamp = 13;

    public int $invalid_length_transaction_amount = 14;

    public int $invalid_length_transaction_currency = 3;

    public int $invalid_length_bill_number = 25;

    public int $invalid_length_store_label = 25;

    public int $invalid_length_terminal_label = 25;

    public int $invalid_length_purpose_of_transaction = 25;

    public int $invalid_length_merchant_id = 32;

    public int $invalid_length_acquiring_bank = 32;

    public int $invalid_length_mobile_number = 25;

    public int $invalid_length_account_information = 32;

    public int $invalid_length_merchant_name_language_template = 99;

    public int $invalid_length_upi_merchant = 99;

    public int $invalid_length_language_perference = 2;

    public int $invalid_length_merchant_name_alternative_language = 25;

    public int $invalid_length_merchant_city_alternative_language = 15;
}
