<?php
namespace App\Service;

use App\Dao\BaseDao;
use WebSocket\Client;

abstract class BaseService {
    protected BaseDao $dao;

    public function getAll(): array {
        return $this->dao->findAll();
    }

    public function getById(int $id): ?array {
        return $this->dao->findById($id);
    }

    public function delete(int $id): bool {
        return $this->dao->delete($id);
    }

    protected function broadcastRealtime(string $event, array $payload): void {
        try {
            $wsUrl = $_ENV['WS_URL'] ?? 'ws://127.0.0.1:3000';
            $client = new Client($wsUrl, ['timeout' => 1]);
            $client->text(json_encode([
                'event' => $event,
                'data'  => $payload
            ]));
            $client->close();
        } catch (\Throwable $e) {
            // Tetap lanjut jika server WebSocket belum dijalankan pada tahap draft
        }
    }
}
