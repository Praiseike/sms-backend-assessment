<?php

namespace App\DTOs;

class SmsStatusResponse
{
    public function __construct(
        public string $status,
        public ?bool $delivered = null,
        public ?string $error = null,
    ) {}
}