<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Educational\Leave\StudentLeaveRequest;

class LeaveRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public $leaveRequest;

    public function __construct(StudentLeaveRequest $leaveRequest)
    {
        $this->leaveRequest = $leaveRequest->load(['student.userInformation', 'academicYear', 'semester']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Student Leave Request: ' . ($this->leaveRequest->student->userInformation->full_name ?? 'Student'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.leave.request',
        );
    }
}
