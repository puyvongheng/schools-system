<?php

namespace App\Services\Notification;

use Twilio\Rest\Client;

class SmsService
{
    protected $client;
    protected $from;

    public function __construct()
    {
        $this->client = new Client(
            env('TWILIO_SID'),
            env('TWILIO_TOKEN')
        );

        $this->from = env('TWILIO_FROM');
    }

    /** Send basic SMS */
    public function send(string $phone, string $message)
    {
        return $this->client->messages->create($phone, [
            'from' => $this->from,
            'body' => $message
        ]);
    }

    /** Send OTP SMS */
    public function sendOtp(string $phone, string $otp)
    {
        $msg = "Your OTP code is: {$otp}";
        return $this->send($phone, $msg);
    }

    /** Send SMS with auto-delete style (text only) */
    public function sendWarning(string $phone, string $message)
    {
        return $this->send($phone, "⚠️ " . $message);
    }
}
