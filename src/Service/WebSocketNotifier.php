<?php
namespace App\Service;

use App\Contract\RealtimeNotifierInterface;
use Throwable;
use WebSocket\Client;

/**
 * Implementasi notifier WebSocket ke server Node.js (port 3000) dengan timeout singkat.
 */
class WebSocketNotifier implements RealtimeNotifierInterface {
    private string $wsUrl;
    private int $timeoutSeconds;

    public function __construct(?string $wsUrl = null, int $timeoutSeconds = 1) {
        $this->wsUrl = $wsUrl ?? ($_ENV['WS_URL'] ?? 'ws://127.0.0.1:3000');
        $this->timeoutSeconds = max(1, $timeoutSeconds);
    }

    public function notify(string $event, array $payload): void {
        try {
            $client = new Client($this->wsUrl, ['timeout' => $this->timeoutSeconds]);
            $client->text(json_encode([
                'event' => $event,
                'data'  => $payload,
            ]));
            $client->close();
        } catch (Throwable $e) {
            error_log('[WebSocketNotifier] ' . $e->getMessage());
        }
    }
}
