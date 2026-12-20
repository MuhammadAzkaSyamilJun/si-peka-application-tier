<?php
namespace App\Service;

use App\Dao\PengaturanTurnamenDao;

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
        $id = $this->dao->insert($data);
        $this->broadcastRealtime('PENGATURAN_UPDATED', ['action' => 'CREATE', 'id' => $id]);
        $this->broadcastRealtime('FASE_UPDATED', ['action' => 'CREATE', 'id_turnamen' => $id]);
        $this->broadcastRealtime('KLASEMEN_UPDATED', ['action' => 'CREATE', 'id_turnamen' => $id]);
        return $id;
    }

    public function hasPertandingan(int $id): bool {
        return $this->dao->hasPertandingan($id);
    }

    public function update(int $id, array $data): bool {
        $existing = $this->dao->findById($id);
        if (!$existing) {
            return false;
        }
        $merged = array_merge($existing, $data);
        $ok = $this->dao->update($id, $merged);
        if ($ok) {
            $this->broadcastRealtime('PENGATURAN_UPDATED', ['action' => 'UPDATE', 'id' => $id]);
        }
        return $ok;
    }

    public function delete(int $id): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        $ok = $this->dao->delete($id);
        if ($ok) {
            $this->broadcastRealtime('PENGATURAN_UPDATED', ['action' => 'DELETE', 'id' => $id]);
            $this->broadcastRealtime('FASE_UPDATED', ['action' => 'DELETE', 'id_turnamen' => $id]);
            $this->broadcastRealtime('KLASEMEN_UPDATED', ['action' => 'DELETE', 'id_turnamen' => $id]);
        }
        return $ok;
    }
}
