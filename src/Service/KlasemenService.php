<?php
namespace App\Service;

use App\Dao\KlasemenDao;

class KlasemenService extends BaseService {
    public function __construct() {
        $this->dao = new KlasemenDao();
    }

    public function getAll(
        int $limit = 100,
        int $offset = 0,
        ?int $idFase = null,
        ?int $idTurnamen = null
    ): array {
        return $this->dao->findAllDetailed($limit, $offset, $idFase, $idTurnamen);
    }

    public function create(array $data): int {
        $data = $this->computePoinIfMissing($data);
        $id = $this->dao->insert($data);
        $this->broadcastRealtime('KLASEMEN_UPDATED', ['action' => 'CREATE', 'id' => $id]);
        return $id;
    }

    public function update(int $id, array $data): bool {
        $existing = $this->dao->findById($id);
        if (!$existing) {
            return false;
        }
        $merged = array_merge($existing, $data);
        if (!array_key_exists('poin', $data) && array_key_exists('menang', $data)) {
            unset($merged['poin']);
        }
        $merged = $this->computePoinIfMissing($merged);
        $ok = $this->dao->update($id, $merged);
        if ($ok) {
            $this->broadcastRealtime('KLASEMEN_UPDATED', ['action' => 'UPDATE', 'id' => $id]);
        }
        return $ok;
    }

    public function delete(int $id): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        $ok = $this->dao->delete($id);
        if ($ok) {
            $this->broadcastRealtime('KLASEMEN_UPDATED', ['action' => 'DELETE', 'id' => $id]);
        }
        return $ok;
    }

    private function computePoinIfMissing(array $data): array {
        if (!isset($data['poin']) || $data['poin'] === '') {
            $poinMenang = $this->dao->findPoinMenangByFase((int) $data['id_fase']);
            $data['poin'] = (int) ($data['menang'] ?? 0) * $poinMenang;
        }
        return $data;
    }
}
