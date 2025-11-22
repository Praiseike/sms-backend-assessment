<?php

namespace App\Services\Sms;

use App\DTOs\SmsSendResponse;
use App\DTOs\SmsStatusResponse;

class TermiiSmsProvider extends AbstractSmsProvider
{
    private string $senderId;

    public function __construct(string $apiKey, string $senderId = 'N-Alert')
    {
        parent::__construct($apiKey, 'https://api.ng.termii.com/api');
        $this->senderId = $senderId;
    }

    public function send(string $recipient, string $message): SmsSendResponse
    {
        try {
            $response = $this->makeHttpRequest('post', '/sms/send', [
                'to' => $recipient,
                'from' => $this->senderId,
                'sms' => $message,
                'type' => 'plain',
                'channel' => 'generic',
                'api_key' => $this->apiKey,
            ]);

            if (isset($response['message_id'])) {
                return new SmsSendResponse(true, $response['message_id']);
            }

            return new SmsSendResponse(false, null, $response['message'] ?? 'Unknown error');
        } catch (\Exception $e) {
            return new SmsSendResponse(false, null, $e->getMessage());
        }
    }

    public function getStatus(string $messageId): SmsStatusResponse
    {
        // Termii doesn't provide direct status API, return unknown
        return new SmsStatusResponse('unknown');
    }
}