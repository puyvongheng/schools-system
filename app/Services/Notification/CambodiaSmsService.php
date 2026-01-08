<?php

namespace App\Services\Notification;

use Illuminate\Support\Facades\Http;

class CambodiaSmsService
{
    /* SMART AXIATA SMS */
    public function sendSmart(string $phone, string $message)
    {
        $payload = [
            'username' => env('SMART_API_USERNAME'),
            'password' => env('SMART_API_PASSWORD'),
            'sender'   => env('SMART_SENDER_NAME'),
            'to'       => $phone,
            'message'  => $message
        ];

        return Http::post(env('SMART_API_URL'), $payload)->json();
    }

    /* CELLCARD SMS */
    public function sendCellcard(string $phone, string $message)
    {
        $payload = [
            'api_key' => env('CELLCARD_API_KEY'),
            'sender'  => env('CELLCARD_SENDER_NAME'),
            'msisdn'  => $phone,
            'msg'     => $message,
        ];

        return Http::post(env('CELLCARD_API_URL'), $payload)->json();
    }

    /* METFONE SMS */
    public function sendMetfone(string $phone, string $message)
    {
        $payload = [
            'user'    => env('METFONE_USER'),
            'pass'    => env('METFONE_PASS'),
            'sender'  => env('METFONE_SENDER_NAME'),
            'phone'   => $phone,
            'content' => $message,
        ];

        return Http::post(env('METFONE_API_URL'), $payload)->json();
    }

    /* UNIFIED FUNCTION */
    public function send(string $provider, string $phone, string $message)
    {
        return match ($provider) {
            'smart'    => $this->sendSmart($phone, $message),
            'cellcard' => $this->sendCellcard($phone, $message),
            'metfone'  => $this->sendMetfone($phone, $message),
            default    => ['error' => 'Unknown provider']
        };
    }
}
