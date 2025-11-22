<?php

namespace App\Services\Sms;

use App\DTOs\SmsSendResponse;
use App\DTOs\SmsStatusResponse;
use Illuminate\Support\Facades\Http;

abstract class AbstractSmsProvider implements MessageServiceInterface
{
    protected string $apiKey;
    protected string $baseUrl;

    public function __construct(string $apiKey, string $baseUrl)
    {
        $this->apiKey = $apiKey;
        $this->baseUrl = $baseUrl;
    }

    protected function makeHttpRequest(string $method, string $endpoint, array $data = []): array
    {
        $response = Http::timeout(30)->$method($this->baseUrl . $endpoint, $data);

        return $response->json();
    }

    abstract public function send(string $recipient, string $message): SmsSendResponse;

    abstract public function getStatus(string $messageId): SmsStatusResponse;
}