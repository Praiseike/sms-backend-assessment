<?php

namespace App\Services\Sms;

use App\DTOs\SmsSendResponse;
use App\DTOs\SmsStatusResponse;

interface MessageServiceInterface
{
    public function send(string $recipient, string $message): SmsSendResponse;

    public function getStatus(string $messageId): SmsStatusResponse;
}