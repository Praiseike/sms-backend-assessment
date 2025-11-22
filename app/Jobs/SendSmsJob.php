<?php

namespace App\Jobs;

use App\Models\SmsMessage;
use App\Services\Sms\MessageServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class SendSmsJob implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public array $backoff = [60, 300, 900]; // 1min, 5min, 15min

    public function __construct(
        public SmsMessage $smsMessage
    ) {}

    /**
     * Execute the job.
     */
    public function handle(MessageServiceInterface $smsService): void
    {
        DB::transaction(function () use ($smsService) {
            // Refresh the model to get latest status
            $this->smsMessage->refresh();

            // Check if still scheduled and not already sent (concurrency safety)
            if ($this->smsMessage->status !== SmsMessage::STATUS_SCHEDULED || $this->smsMessage->sent_at !== null) {
                return; // Already processed
            }

            $response = $smsService->send($this->smsMessage->recipient, $this->smsMessage->message_content);

            if ($response->success) {
                $this->smsMessage->update([
                    'status' => SmsMessage::STATUS_SENT,
                    'sent_at' => now(),
                    'external_message_id' => $response->messageId,
                ]);
            } else {
                $this->smsMessage->update([
                    'status' => SmsMessage::STATUS_FAILED,
                    'error_message' => $response->error,
                ]);
            }
        });
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        // Update the message status to failed with the final error
        $this->smsMessage->update([
            'status' => SmsMessage::STATUS_FAILED,
            'error_message' => 'Job failed after retries: ' . $exception->getMessage(),
        ]);
    }
}
