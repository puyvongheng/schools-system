<?php

namespace App\Jobs;

use App\Services\Notification\TelegramFluent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendTelegramNotification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     *
     * Pass a fully-configured TelegramFluent builder and it will be
     * dispatched to the queue and sent asynchronously.
     *
     * Example:
     *   SendTelegramNotification::dispatch(
     *       TelegramFluent::make()
     *           ->chat('123456789')
     *           ->title('Order Placed')
     *           ->message('Your order #1001 has been received.')
     *           ->buttons([['text' => 'Track', 'url' => 'https://example.com/track/1001']])
     *   );
     */


    // ព្យាយាមផ្ញើឡើងវិញ ៥ ដងបើបរាជ័យ
    public $tries = 5;


    // រង់ចាំ ៣០ វិនាទី ចាំផ្ញើឡើងវិញ (ការពារ Rate Limit)
    public function backoff(): int
    {
        return 30;
    }



    public function __construct(
        protected TelegramFluent $telegram
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->telegram->send();
    }
}
