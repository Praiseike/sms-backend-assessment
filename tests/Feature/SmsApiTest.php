<?php

namespace Tests\Feature;

use App\Models\SmsMessage;
use App\Services\Sms\MessageServiceInterface;
use App\DTOs\SmsSendResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SmsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_sms_success()
    {
        // Mock the SMS service
        $this->mock(MessageServiceInterface::class, function ($mock) {
            $mock->shouldReceive('send')
                ->once()
                ->andReturn(new SmsSendResponse(true, 'test-message-id-123'));
        });

        $response = $this->postJson('/api/sms/send', [
            'recipient' => '+1234567890',
            'message' => 'Test message',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'id' => 1,
                'status' => 'sent',
                'message' => 'SMS sent successfully',
            ]);

        $this->assertDatabaseHas('sms_messages', [
            'recipient' => '+1234567890',
            'message_content' => 'Test message',
            'status' => 'sent',
            'external_message_id' => 'test-message-id-123',
        ]);
    }

    public function test_send_sms_validation_error()
    {
        $response = $this->postJson('/api/sms/send', [
            'recipient' => 'invalid',
            'message' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['recipient', 'message']);
    }

    public function test_schedule_sms()
    {
        Queue::fake();

        $scheduledAt = now()->addHour()->toISOString();

        $response = $this->postJson('/api/sms/schedule', [
            'recipient' => '+1234567890',
            'message' => 'Scheduled message',
            'scheduled_at' => $scheduledAt,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'id' => 1,
                'status' => 'scheduled',
                'message' => 'SMS scheduled successfully',
            ]);

        $this->assertDatabaseHas('sms_messages', [
            'recipient' => '+1234567890',
            'message_content' => 'Scheduled message',
            'status' => 'scheduled',
        ]);
    }

    public function test_schedule_sms_past_time_validation()
    {
        $scheduledAt = now()->subHour()->toISOString();

        $response = $this->postJson('/api/sms/schedule', [
            'recipient' => '+1234567890',
            'message' => 'Test message',
            'scheduled_at' => $scheduledAt,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['scheduled_at']);
    }

    public function test_list_sms()
    {
        SmsMessage::factory()->count(3)->create();

        $response = $this->getJson('/api/sms');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'recipient', 'message_content', 'status']
                ],
            ]);
    }

    public function test_list_sms_with_status_filter()
    {
        SmsMessage::factory()->create(['status' => 'sent']);
        SmsMessage::factory()->create(['status' => 'pending']);

        $response = $this->getJson('/api/sms?status=sent');

        $response->assertStatus(200);

        $data = $response->json('data');

        foreach ($data as $item) {
            $this->assertEquals('sent', $item['status']);
        }
    }

    public function test_show_sms()
    {
        $sms = SmsMessage::factory()->create([
            'recipient' => '+1234567890',
            'message_content' => 'Test message',
            'status' => 'sent',
        ]);

        $response = $this->getJson("/api/sms/{$sms->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $sms->id,
                'recipient' => '+1234567890',
                'message' => 'Test message',
                'status' => 'sent',
            ]);
    }

    public function test_show_sms_not_found()
    {
        $response = $this->getJson('/api/sms/99999');

        $response->assertStatus(404);
    }

    public function test_message_too_long_validation()
    {
        $longMessage = str_repeat('a', 161); // Over 160 characters

        $response = $this->postJson('/api/sms/send', [
            'recipient' => '+1234567890',
            'message' => $longMessage,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['message']);
    }
}