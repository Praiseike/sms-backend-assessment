<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendSmsRequest;
use App\Http\Requests\ScheduleSmsRequest;
use App\Jobs\SendSmsJob;
use App\Models\SmsMessage;
use App\Services\Sms\MessageServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SmsController extends Controller
{
    public function __construct(
        private MessageServiceInterface $smsService
    ) {}

    public function send(SendSmsRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $smsMessage = SmsMessage::create([
                'recipient' => $request->recipient,
                'message_content' => $request->message,
                'status' => SmsMessage::STATUS_PENDING,
            ]);

            // Send immediately
            $response = $this->smsService->send($request->recipient, $request->message);

            if ($response->success) {
                $smsMessage->update([
                    'status' => SmsMessage::STATUS_SENT,
                    'sent_at' => now(),
                    'external_message_id' => $response->messageId,
                ]);
            } else {
                $smsMessage->update([
                    'status' => SmsMessage::STATUS_FAILED,
                    'error_message' => $response->error,
                ]);
            }

            return response()->json([
                'id' => $smsMessage->id,
                'status' => $smsMessage->status,
                'message' => $response->success ? 'SMS sent successfully' : 'Failed to send SMS',
            ], $response->success ? 200 : 500);
        });
    }

    public function schedule(ScheduleSmsRequest $request): JsonResponse
    {
        $scheduledAt = \Carbon\Carbon::parse($request->scheduled_at);

        $smsMessage = SmsMessage::create([
            'recipient' => $request->recipient,
            'message_content' => $request->message,
            'status' => SmsMessage::STATUS_SCHEDULED,
            'scheduled_at' => $scheduledAt,
        ]);

        // Dispatch job with delay
        SendSmsJob::dispatch($smsMessage)->delay($scheduledAt);

        return response()->json([
            'id' => $smsMessage->id,
            'status' => 'scheduled',
            'scheduled_at' => $scheduledAt->toISOString(),
            'message' => 'SMS scheduled successfully',
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $smsMessage = SmsMessage::findOrFail($id);

        // If has external_message_id, get status from provider
        $statusResponse = null;
        if ($smsMessage->external_message_id) {
            $statusResponse = $this->smsService->getStatus($smsMessage->external_message_id);
        }

        return response()->json([
            'id' => $smsMessage->id,
            'recipient' => $smsMessage->recipient,
            'message' => $smsMessage->message_content,
            'status' => $smsMessage->status,
            'scheduled_at' => $smsMessage->scheduled_at?->toISOString(),
            'sent_at' => $smsMessage->sent_at?->toISOString(),
            'external_status' => $statusResponse?->status,
            'delivered' => $statusResponse?->delivered,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = SmsMessage::query();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $smsMessages = $query->paginate(20);

        return response()->json($smsMessages);
    }
}
