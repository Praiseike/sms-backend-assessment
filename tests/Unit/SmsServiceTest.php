<?php

namespace Tests\Unit;

use App\Services\Sms\TermiiSmsProvider;
use App\Services\Sms\TwilioSmsProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsServiceTest extends TestCase
{
    public function test_termii_send_success()
    {
        Http::fake([
            'https://api.ng.termii.com/api/sms/send' => Http::response([
                'message_id' => '12345',
                'message' => 'Successfully Sent',
            ], 200),
        ]);

        $provider = new TermiiSmsProvider('api_key', 'sender');
        $response = $provider->send('+1234567890', 'Test message');

        $this->assertTrue($response->success);
        $this->assertEquals('12345', $response->messageId);
        $this->assertNull($response->error);
    }

    public function test_termii_send_failure()
    {
        Http::fake([
            'https://api.ng.termii.com/api/sms/send' => Http::response([
                'message' => 'Invalid API key',
            ], 400),
        ]);

        $provider = new TermiiSmsProvider('api_key', 'sender');
        $response = $provider->send('+1234567890', 'Test message');

        $this->assertFalse($response->success);
        $this->assertNull($response->messageId);
        $this->assertEquals('Invalid API key', $response->error);
    }

    public function test_twilio_send_success()
    {
        Http::fake([
            'https://api.twilio.com/2010-04-01/Accounts/sid/Messages.json' => Http::response([
                'sid' => 'SM12345',
                'status' => 'queued',
            ], 201),
        ]);

        $provider = new TwilioSmsProvider('sid', 'token', '+1234567890');
        $response = $provider->send('+0987654321', 'Test message');

        $this->assertTrue($response->success);
        $this->assertEquals('SM12345', $response->messageId);
        $this->assertNull($response->error);
    }

    public function test_twilio_send_failure()
    {
        Http::fake([
            'https://api.twilio.com/2010-04-01/Accounts/sid/Messages.json' => Http::response([
                'message' => 'Invalid to number',
            ], 400),
        ]);

        $provider = new TwilioSmsProvider('sid', 'token', '+1234567890');
        $response = $provider->send('+0987654321', 'Test message');

        $this->assertFalse($response->success);
        $this->assertNull($response->messageId);
        $this->assertEquals('Invalid to number', $response->error);
    }

    public function test_twilio_get_status_success()
    {
        Http::fake([
            'https://api.twilio.com/2010-04-01/Accounts/sid/Messages/SM12345.json' => Http::response([
                'status' => 'delivered',
            ], 200),
        ]);

        $provider = new TwilioSmsProvider('sid', 'token', '+1234567890');
        $response = $provider->getStatus('SM12345');

        $this->assertEquals('delivered', $response->status);
        $this->assertTrue($response->delivered);
        $this->assertNull($response->error);
    }
}
