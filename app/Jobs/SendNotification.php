<?php

namespace App\Jobs;

use App\Services\Notification\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendNotification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     *
     * Pass a fully-configured NotificationService builder and it will be
     * dispatched to the queue and sent asynchronously.
     *
     * Examples:
     *
     *   // To a single user
     *   SendNotification::dispatch(
     *       NotificationService::toUser($userId)
     *           ->title('Payment Received')
     *           ->message('Your payment of $50 has been confirmed.')
     *           ->success()
     *   );
     *
     *   // To all admins
     *   SendNotification::dispatch(
     *       NotificationService::toAdmins()
     *           ->title('New Student Payment')
     *           ->subtitle('John Doe')
     *           ->icon('💳')
     *           ->category('student_payment')
     *           ->priority(1)
     *           ->message('Student John Doe paid $250.')
     *           ->warning('Pending review')
     *           ->actions([
     *               ['label' => '👁 View Invoice', 'action' => 'open_url', 'type' => 'primary',
     *                'url' => url('student-payments/show/1')],
     *           ])
     *   );
     *
     *   // To all users
     *   SendNotification::dispatch(
     *       NotificationService::toAll()
     *           ->title('System Maintenance')
     *           ->message('The system will be down for maintenance at midnight.')
     *           ->urgent()
     *   );
     */
    public function __construct(
        protected NotificationService $notification
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->notification->send();
    }
}
