<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

class SendEmail implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     *
     * Pass any Mailable and a recipient address (or array of addresses)
     * and the email will be sent asynchronously by the queue worker.
     *
     * Examples:
     *
     *   // Send an invoice email to a student
     *   SendEmail::dispatch(
     *       new \App\Mail\InvoiceMail($invoiceData),
     *       $student->email
     *   );
     *
     *   // Send to multiple recipients    សម្រាប់ប្រើប្រាស់បន្ថែម
     *   SendEmail::dispatch(
     *       new \App\Mail\InvoiceMail($invoiceData),
     *       ['admin@school.edu', 'finance@school.edu']
     *   );
     *
     *   // CC / BCC: configure inside the Mailable itself before dispatching
     *   $mail = (new \App\Mail\InvoiceMail($invoiceData))
     *               ->cc('manager@school.edu')
     *               ->bcc('audit@school.edu');
     *   SendEmail::dispatch($mail, $student->email);
     */
    public function __construct(
        protected Mailable $mailable,
        protected string|array $to
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Mail::to($this->to)->send($this->mailable);
    }
}
