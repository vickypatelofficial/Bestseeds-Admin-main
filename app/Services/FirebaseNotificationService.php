<?php

namespace App\Services;

use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Illuminate\Support\Facades\Log;

class FirebaseNotificationService
{
    protected Messaging $messaging;

    public function __construct()
    {
        $this->messaging = app('firebase.messaging');
    }

    /**
     * Send notification to a topic (e.g. 'all_users' for broadcast)
     */
    public function sendToTopic(string $topic, string $title, string $body, ?string $imageUrl = null, array $data = []): bool
    {
        try {
            $message = CloudMessage::fromArray([
                'topic'        => $topic,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                    'image' => $imageUrl,
                ],
                'data' => array_map('strval', $data),
            ]);

            $this->messaging->send($message);

            Log::info("FCM sent to topic '$topic'", ['title' => $title]);
            return true;
        } catch (\Exception $e) {
            Log::error('FCM send to topic failed', [
                'topic' => $topic,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send a DATA-ONLY high-priority message to a specific device.
     *
     * Unlike sendToDevice(), this carries no `notification` block. That matters
     * for silent/control messages like `force_logout`: a message WITH a
     * notification payload is handled by the OS tray when the app is in the
     * background or terminated, and the app's background handler does NOT run
     * until the user taps it. A data-only, high-priority message is delivered
     * straight to the background isolate (Android) / wakes the app for a silent
     * background fetch (iOS `content-available`), so the device can act on it
     * (e.g. clear the session) even when backgrounded or killed.
     */
    public function sendDataToDevice(string $fcmToken, array $data = []): bool
    {
        try {
            $message = CloudMessage::fromArray([
                'token'   => $fcmToken,
                'data'    => array_map('strval', $data),
                'android' => [
                    'priority' => 'high',
                ],
                'apns' => [
                    'headers' => [
                        'apns-priority'  => '5',
                        'apns-push-type' => 'background',
                    ],
                    'payload' => [
                        'aps' => [
                            'content-available' => 1,
                        ],
                    ],
                ],
            ]);

            $this->messaging->send($message);

            Log::info('FCM data-only sent to device', ['type' => $data['type'] ?? '']);
            return true;
        } catch (\Exception $e) {
            Log::error('FCM data-only send to device failed', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send notification to a specific device token
     */
    public function sendToDevice(string $fcmToken, string $title, string $body, ?string $imageUrl = null, array $data = []): bool
    {
        try {
            $message = CloudMessage::fromArray([
                'token'        => $fcmToken,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                    'image' => $imageUrl,
                ],
                'data' => array_map('strval', $data),
            ]);

            $this->messaging->send($message);

            Log::info('FCM sent to device', ['title' => $title]);
            return true;
        } catch (\Exception $e) {
            Log::error('FCM send to device failed', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
