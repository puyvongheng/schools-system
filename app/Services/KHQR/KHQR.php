<?php

namespace App\Services\KHQR;

use App\Services\KHQR\sdk\AdditionalDataField;
use App\Services\KHQR\sdk\Amount;
use App\Services\KHQR\sdk\CountryCode;
use App\Services\KHQR\sdk\CRC;
use App\Services\KHQR\sdk\GlobalUniqueIdentifier;
use App\Services\KHQR\sdk\HASH;
use App\Services\KHQR\sdk\MCC;
use App\Services\KHQR\sdk\MerchantCity;
use App\Services\KHQR\sdk\MerchantName;
use App\Services\KHQR\sdk\PayloadFormatIndicator;
use App\Services\KHQR\sdk\PointOfInitiation;
use App\Services\KHQR\sdk\TimeStamp;
use App\Services\KHQR\sdk\TransactionCurrency;
use Exception;

class KHQR
{
    private $crc;

    private $mcc;

    private $hash;

    private $amount;

    private $timestamp;

    private $country_code;

    private $merchant_city;

    private $merchant_name;

    private $point_of_initiation;

    private $transaction_currency;

    private $additional_data_field;

    private $payload_format_indicator;

    private $global_unique_identifier;

    private $bakongToken;

    private $bakongApi = 'https://api-bakong.nbc.gov.kh/v1';

    public function __construct($bakongToken = null)
    {
        $this->crc = new CRC;
        $this->mcc = new MCC;
        $this->hash = new HASH;
        $this->amount = new Amount;
        $this->timestamp = new TimeStamp;
        $this->country_code = new CountryCode;
        $this->merchant_city = new MerchantCity;
        $this->merchant_name = new MerchantName;
        $this->point_of_initiation = new PointOfInitiation;
        $this->transaction_currency = new TransactionCurrency;
        $this->additional_data_field = new AdditionalDataField;
        $this->payload_format_indicator = new PayloadFormatIndicator;
        $this->global_unique_identifier = new GlobalUniqueIdentifier;

        $this->bakongToken = $bakongToken;
    }

    public function create_qr(
        $bank_account,
        $merchant_name,
        $merchant_city,
        $amount,
        $currency,
        $store_label,
        $phone_number,
        $bill_number,
        $terminal_label,
        $isStatic = false
    ) {

        $qr = '';

        $qr .= $this->payload_format_indicator->value();
        $qr .= $isStatic
            ? $this->point_of_initiation->static()
            : $this->point_of_initiation->dynamic();

        $qr .= $this->global_unique_identifier->value($bank_account);
        $qr .= $this->mcc->value();
        $qr .= $this->country_code->value();
        $qr .= $this->merchant_name->value($merchant_name);
        $qr .= $this->merchant_city->value($merchant_city);
        $qr .= $this->timestamp->value();

        if (! $isStatic) {
            $qr .= $this->amount->value($amount);
        }

        $qr .= $this->transaction_currency->value($currency);
        $qr .= $this->additional_data_field->value(
            $store_label,
            $phone_number,
            $bill_number,
            $terminal_label
        );

        $qr .= $this->crc->value($qr);

        return $qr;
    }

    // -----------------------------
    // Generate MD5
    // -----------------------------
    public function generate_md5($qr)
    {
        return $this->hash->md5($qr);
    }

    // -----------------------------
    // Generate QR + MD5 (Bundle)
    // -----------------------------
    public function send_qr_with_md5(
        $bank_account,
        $merchant_name,
        $merchant_city,
        $amount,
        $currency,
        $store_label,
        $phone_number,
        $bill_number,
        $terminal_label,
        $isStatic = false
    ) {
        // 1. Create QR
        $qr = $this->create_qr(
            $bank_account,
            $merchant_name,
            $merchant_city,
            $amount,
            $currency,
            $store_label,
            $phone_number,
            $bill_number,
            $terminal_label,
            $isStatic
        );

        // 2. Generate MD5
        $md5 = $this->generate_md5($qr);

        // 3. Auto-generate deeplink (optional)
        $deeplink = null;
        if ($this->bakongToken) {
            try {
                $deeplink = $this->generate_deeplink($qr);
            } catch (\Exception $e) {
                $deeplink = null; // fail silently
            }
        }

        // 4. Return bundle
        return [
            'qr_string' => $qr,
            'md5' => $md5,
            'deeplink' => $deeplink,
        ];
    }

    // -----------------------------
    // Generate DeepLink
    // -----------------------------
    public function generate_deeplink(
        $qr,
        $callback = 'https://bakong.nbc.org.kh',
        $icon = 'https://static.vecteezy.com/system/resources/previews/049/351/004/non_2x/lazada-icon-logo-symbol-free-png.png',
        $appName = 'KOY-SHOP'
    ) {
        if (! $this->bakongToken) {
            throw new Exception('Bakong Developer Token required');
        }

        $payload = [
            'qr' => $qr,
            'sourceInfo' => [
                'appIconUrl' => $icon,
                'appName' => $appName,
                'appDeepLinkCallback' => $callback,
            ],
        ];

        $ch = curl_init($this->bakongApi.'/generate_deeplink_by_qr');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$this->bakongToken}",
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);

        if ($response['responseCode'] == 0) {
            return $response['data']['shortLink'];
        }

        throw new Exception($response['status']['message']);
    }

    // -----------------------------
    // Check Payment (Server-Side)
    // -----------------------------
    public function check_payment($md5)
    {
        if (! $this->bakongToken) {
            throw new Exception('Bakong Developer Token required');
        }

        $payload = ['md5' => $md5];

        $ch = curl_init($this->bakongApi.'/check_transaction_by_md5');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$this->bakongToken}",
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);

        if ($response['responseCode'] == 0) {
            return 'PAID';
        }

        if ($response['responseCode'] == 1 && $response['errorCode'] == 6) {
            throw new Exception('Developer Token incorrect or expired');
        }

        return 'UNPAID';
    }

    // ------------------------------------------------------
    // Check Bulk Payments (Multiple MD5 in one request)
    // ------------------------------------------------------
    public function check_bulk_payments($md5_list = [])
    {
        if (! $this->bakongToken) {
            throw new Exception('Bakong Developer Token required');
        }

        if (! is_array($md5_list) || count($md5_list) === 0) {
            throw new Exception('md5_list must be a non-empty array');
        }

        $payload = ['md5' => $md5_list];

        $ch = curl_init($this->bakongApi.'/check_transaction_by_md5_list');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$this->bakongToken}",
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);

        // Case 1: fully valid
        if (isset($response['responseCode']) && $response['responseCode'] == 0) {
            // return only md5 which are "SUCCESS"
            return array_map(
                fn ($x) => $x['md5'],
                array_filter(
                    $response['data'],
                    fn ($x) => isset($x['status']) && $x['status'] === 'SUCCESS'
                )
            );
        }

        // Token error
        if ($response['responseCode'] == 1 && $response['errorCode'] == 6) {
            throw new Exception('Your Developer Token is incorrect or expired');
        }

        // Other error: return empty
        return [];
    }
}
