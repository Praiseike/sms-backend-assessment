<?php

namespace App\Services\Sms;

use App\DTOs\SmsSendResponse;
use App\DTOs\SmsStatusResponse;

class SimulateSmsProvider implements MessageServiceInterface
{
    private float $successRate;
    private array $possibleStatuses;

    public function __construct(float $successRate = 0.9)
    {
        $this->successRate = $successRate;
        $this->possibleStatuses = ['sent', 'delivered', 'failed', 'undelivered'];
    }

    public function send(string $recipient, string $message): SmsSendResponse
    {
        // Simulate random success/failure based on success rate
        $isSuccess = mt_rand(0, 100) / 100 <= $this->successRate;

        if ($isSuccess) {
            // Generate fake message ID
            $messageId = 'SIM_' . strtoupper(substr(md5(uniqid()), 0, 10));
            return new SmsSendResponse(true, $messageId);
        } else {
            return new SmsSendResponse(false, null, 'Simulated SMS failure');
        }
    }

    public function getStatus(string $messageId): SmsStatusResponse
    {
        // Simulate random status
        $status = $this->possibleStatuses[array_rand($this->possibleStatuses)];
        $delivered = in_array($status, ['delivered']);

        return new SmsStatusResponse($status, $delivered);
    }
}