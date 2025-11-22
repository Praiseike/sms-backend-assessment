<?php

namespace App\Services\Sms;

use App\DTOs\SmsSendResponse;
use App\DTOs\SmsStatusResponse;
use Illuminate\Support\Facades\Http;

class TwilioSmsProvider extends AbstractSmsProvider
{
    private string $accountSid;
    private string $authToken;
    private string $fromNumber;

    public function __construct(string $accountSid, string $authToken, string $fromNumber)
    {
        $this->accountSid = $accountSid;
        $this->authToken = $authToken;
        $this->fromNumber = $fromNumber;
        parent::__construct('', 'https://api.twilio.com/2010-04-01/Accounts/' . $accountSid);
    }

    public function send(string $recipient, string $message): SmsSendResponse
    {
        try {
            $response = Http::withBasicAuth($this->accountSid, $this->authToken)
                ->asForm()
                ->post($this->baseUrl . '/Messages.json', [
                    'To' => $recipient,
                    'From' => $this->fromNumber,
                    'Body' => $message,
                ]);

            $data = $response->json();

            if ($response->successful() && isset($data['sid'])) {
                return new SmsSendResponse(true, $data['sid']);
            }

            return new SmsSendResponse(false, null, $data['message'] ?? 'Unknown error');
        } catch (\Exception $e) {
            return new SmsSendResponse(false, null, $e->getMessage());
        }
    }

    public function getStatus(string $messageId): SmsStatusResponse
    {
        try {
            $response = Http::withBasicAuth($this->accountSid, $this->authToken)
                ->get($this->baseUrl . '/Messages/' . $messageId . '.json');

            $data = $response->json();

            if ($response->successful()) {
                $status = $data['status'];
                $delivered = in_array($status, ['delivered', 'received']);
                return new SmsStatusResponse($status, $delivered);
            }

            return new SmsStatusResponse('unknown', null, $data['message'] ?? 'Unknown error');
        } catch (\Exception $e) {
            return new SmsStatusResponse('unknown', null, $e->getMessage());
        }
    }
}