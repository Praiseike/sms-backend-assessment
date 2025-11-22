<?php

namespace App\DTOs;

class SmsSendResponse
{
    public function __construct(
        public bool $success,
        public ?string $messageId = null,
        public ?string $error = null,
    ) {}
}