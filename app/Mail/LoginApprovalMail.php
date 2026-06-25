<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LoginApprovalMail extends Mailable
{
    use Queueable, SerializesModels;

    public $approvalUrl;

    public $userName;

    /**
     * Create a new message instance.
     */
    public function __construct($userName, $approvalUrl)
    {
        $this->userName = $userName;
        $this->approvalUrl = $approvalUrl;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Login Approval Request - តើពិតជាអ្នកមែនទេ?',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.login_approval',
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}
