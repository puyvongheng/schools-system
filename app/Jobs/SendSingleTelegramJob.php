<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Services\Notification\TelegramService;

class SendSingleTelegramJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public function backoff(): int
    {
        return 10;
    }

    public function __construct(
        protected string $batchId,
        protected string $chatId,
        protected string $message,
        protected ?string $filePath,
        protected bool $isImage
    ) {}

    public function handle(): void
    {
        if (Cache::get("telegram_bulk_{$this->batchId}_cancelled", false)) {
            return;
        }

        try {
            $response = null;
            if ($this->filePath && file_exists($this->filePath)) {
                if ($this->isImage) {
                    $response = TelegramService::sendPhotoLocal($this->filePath, $this->message, $this->chatId);
                } else {
                    $response = TelegramService::sendDocumentLocal($this->filePath, $this->message, $this->chatId);
                }
            } else {
                $response = TelegramService::sendMessage($this->message, $this->chatId);
            }
            
            // Check Telegram API response
            if (isset($response['ok']) && $response['ok'] === true) {
                $this->incrementProgress('sent');
            } else {
                $errorCode = $response['error_code'] ?? 500;
                $description = $response['description'] ?? 'Unknown error';
                
                // If Rate Limit (429) or Server Error (500+), throw exception to trigger retry
                if ($errorCode == 429 || $errorCode >= 500) {
                    throw new \Exception("Telegram API Error {$errorCode}: {$description}");
                }
                
                // For other errors (like 400 Bad Request / chat not found), it's a permanent failure
                Log::error("Failed to send telegram message to {$this->chatId} in batch {$this->batchId}. Reason: {$description}");
                $this->incrementProgress('failed', $description);
            }
            
        } catch (\Exception $e) {
            // Connection errors or explicitly thrown rate limits
            Log::warning("Retrying telegram message to {$this->chatId} due to: " . $e->getMessage());
            
            // If we have exceeded our max tries, record as failed
            if ($this->attempts() >= $this->tries) {
                Log::error("Max retries reached for {$this->chatId} in batch {$this->batchId}");
                $this->incrementProgress('failed', $e->getMessage());
            } else {
                // Re-throw to actually trigger the queue retry
                throw $e;
            }
        }
    }

    protected function incrementProgress(string $status, string $errorDesc = ''): void
    {
        $cacheKey = "telegram_bulk_{$this->batchId}";
        
        Cache::increment("{$cacheKey}_{$status}");

        if ($status === 'failed') {
            $chatTitle = \App\Models\UserInformation\TelegramChat::where('chat_id', $this->chatId)->value('title') ?? 'Unknown Chat';
            $failedItem = "{$chatTitle} (ID: {$this->chatId})";
            if (!empty($errorDesc)) {
                $failedItem .= " => Error: {$errorDesc}";
            }

            $lock = Cache::lock("{$cacheKey}_lock", 10);
            try {
                $lock->block(5);
                $list = Cache::get("{$cacheKey}_failed_list", []);
                $list[] = $failedItem;
                Cache::put("{$cacheKey}_failed_list", $list, now()->addHours(2));
            } catch (\Exception $e) {
                Log::error("Failed to acquire lock to update failed list for {$this->chatId}");
            } finally {
                optional($lock)->release();
            }
        }
    }
}
