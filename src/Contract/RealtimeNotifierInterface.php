<?php
namespace App\Contract;

/**
 * Kontrak pengiriman sinyal broadcast real-time ke WebSocket server (ISP & DIP).
 */
interface RealtimeNotifierInterface {
    public function notify(string $event, array $payload): void;
}
