<?php

namespace App\Services\Notification;

use Illuminate\Support\Facades\Mail;

class EmailService
{
    protected string $from;

    public function __construct(?string $from = null)
    {
        $this->from = $from ?? env('MAIL_FROM_ADDRESS');
    }

    /** Send simple email */
    public function send(string $to, string $subject, string $message)
    {
        return Mail::raw($message, function ($mail) use ($to, $subject) {
            $mail->from($this->from)
                ->to($to)
                ->subject($subject);
        });
    }

    /** Send HTML email */
    public function sendHtml(string $to, string $subject, string $html)
    {
        return Mail::send([], [], function ($mail) use ($to, $subject, $html) {
            $mail->from($this->from)
                ->to($to)
                ->subject($subject)
                ->html($html);
        });
    }

    /** Send email with attachment */
    public function sendAttachment(string $to, string $subject, string $message, string $filePath)
    {
        return Mail::raw($message, function ($mail) use ($to, $subject, $filePath) {
            $mail->from($this->from)
                ->to($to)
                ->subject($subject)
                ->attach($filePath);
        });
    }

    /** Send OTP email */
    public function sendOtp(string $to, string $otp)
    {
        $html = "
            <h2>Your OTP Code</h2>
            <p style='font-size:22px'><b>{$otp}</b></p>
            <p>This code expires in 5 minutes.</p>
        ";

        return $this->sendHtml($to, 'Your OTP Code', $html);
    }

    /** Broadcast to many email addresses */
    public function broadcast(array $emails, string $subject, string $message)
    {
        foreach ($emails as $email) {
            $this->send($email, $subject, $message);
        }

        return true;
    }
}
