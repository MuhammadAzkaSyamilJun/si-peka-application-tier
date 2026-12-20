<?php
namespace App\Service;

use App\Dao\PengaturanTurnamenDao;
use InvalidArgumentException;
use PDOException;

/**
 * Service untuk logika bisnis dan validasi Pengaturan Turnamen.
 */
class PengaturanTurnamenService extends BaseService {
    public function __construct() {
        $this->dao = new PengaturanTurnamenDao();
    }

    public function getAll(int $limit = 100, int $offset = 0, ?int $idGame = null): array {
        return $this->dao->findAllDetailed($limit, $offset, $idGame);
    }

    public function getFirstId(): ?int {
        return $this->dao->findFirstId();
    }

    public function create(array $data): int {
        $this->validatePayload($data);
        try {
            $id = $this->dao->insert($data);
        } catch (PDOException $e) {
            error_log('[PengaturanTurnamenService::create] ' . $e->getMessage());
            throw $e;
        }

        $this->broadcastRealtime('PENGATURAN_UPDATED', ['action' => 'CREATE', 'id' => $id]);
        $this->broadcastRealtime('FASE_UPDATED', ['action' => 'CREATE', 'id_turnamen' => $id]);
        $this->broadcastRealtime('KLASEMEN_UPDATED', ['action' => 'CREATE', 'id_turnamen' => $id]);
        return $id;
    }

    public function hasPertandingan(int $id): bool {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID pengaturan turnamen harus lebih besar dari 0');
        }
        return $this->dao->hasPertandingan($id);
    }

    public function update(int $id, array $data): bool {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID pengaturan turnamen harus lebih besar dari 0');
        }
        $existing = $this->dao->findById($id);
        if (!$existing) {
            return false;
        }

        $merged = array_merge($existing, $data);
        $this->validatePayload($merged);

        try {
            $ok = $this->dao->update($id, $merged);
        } catch (PDOException $e) {
            error_log('[PengaturanTurnamenService::update] ' . $e->getMessage());
            throw $e;
        }

        if ($ok) {
            $this->broadcastRealtime('PENGATURAN_UPDATED', ['action' => 'UPDATE', 'id' => $id]);
        }
        return $ok;
    }

    public function delete(int $id): bool {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID pengaturan turnamen harus lebih besar dari 0');
        }
        if (!$this->dao->findById($id)) {
            return false;
        }

        try {
            $ok = $this->dao->delete($id);
        } catch (PDOException $e) {
            error_log('[PengaturanTurnamenService::delete] ' . $e->getMessage());
            throw $e;
        }

        if ($ok) {
            $this->broadcastRealtime('PENGATURAN_UPDATED', ['action' => 'DELETE', 'id' => $id]);
            $this->broadcastRealtime('FASE_UPDATED', ['action' => 'DELETE', 'id_turnamen' => $id]);
            $this->broadcastRealtime('KLASEMEN_UPDATED', ['action' => 'DELETE', 'id_turnamen' => $id]);
        }
        return $ok;
    }

    private function validatePayload(array $data): void {
        $idGame = $data['id_game'] ?? $data['id_cabang'] ?? null;
        if (!is_numeric($idGame) || (int) $idGame <= 0) {
            throw new InvalidArgumentException('ID game wajib diisi dan harus berupa angka positif');
        }
        if (trim((string) ($data['nama_turnamen'] ?? '')) === '') {
            throw new InvalidArgumentException('Nama turnamen tidak boleh kosong');
        }
        foreach (['poin_menang', 'poin_seri', 'poin_kalah'] as $field) {
            if (isset($data[$field]) && (int) $data[$field] < 0) {
                throw new InvalidArgumentException("{$field} tidak boleh bernilai negatif");
            }
        }
        foreach (['bo_liga', 'bo_playoff', 'top_lolos_playoff'] as $field) {
            if (isset($data[$field]) && (int) $data[$field] < 1) {
                throw new InvalidArgumentException("{$field} minimal bernilai 1");
            }
        }
        if (isset($data['ws_port']) && ((int) $data['ws_port'] < 1 || (int) $data['ws_port'] > 65535)) {
            throw new InvalidArgumentException('Port WebSocket harus berada di antara 1 dan 65535');
        }
    }
}
