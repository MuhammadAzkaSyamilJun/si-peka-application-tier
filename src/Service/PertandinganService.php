<?php
namespace App\Service;

use App\Dao\PertandinganDao;

class PertandinganService extends BaseService {
    public function __construct() {
        $this->dao = new PertandinganDao();
    }

    public function getAll(
        int $limit = 50,
        int $offset = 0,
        ?int $idFase = null,
        ?int $idTurnamen = null,
        ?string $status = null,
        ?string $keyword = null
    ): array {
        return $this->dao->findAllDetailed($limit, $offset, $idFase, $idTurnamen, $status, $keyword);
    }

    public function create(array $data): int {
        $data = $this->resolvePemenang($data);
        $id = $this->dao->insert($data);
        $this->broadcastRealtime('PERTANDINGAN_UPDATED', ['action' => 'CREATE', 'id' => $id]);
        return $id;
    }

    public function update(int $id, array $data): bool {
        $existing = $this->dao->findById($id);
        if (!$existing) {
            return false;
        }
        $merged = array_merge($existing, $data);
        if (!array_key_exists('id_pemenang', $data)) {
            unset($merged['id_pemenang']);
        }
        $merged = $this->resolvePemenang($merged);
        $ok = $this->dao->update($id, $merged);
        if ($ok) {
            $this->broadcastRealtime('PERTANDINGAN_UPDATED', [
                'action'       => 'UPDATE',
                'id'           => $id,
                'status_match' => strtoupper($merged['status_match'] ?? 'TERJADWAL')
            ]);
        }
        return $ok;
    }

    public function delete(int $id): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        $ok = $this->dao->delete($id);
        if ($ok) {
            $this->broadcastRealtime('PERTANDINGAN_UPDATED', ['action' => 'DELETE', 'id' => $id]);
        }
        return $ok;
    }

    private function resolvePemenang(array $data): array {
        $status = strtoupper($data['status_match'] ?? 'TERJADWAL');
        if ($status !== 'SELESAI') {
            $data['id_pemenang'] = null;
            return $data;
        }
        if (empty($data['id_pemenang'])) {
            $skorA = (int) ($data['skor_a'] ?? 0);
            $skorB = (int) ($data['skor_b'] ?? 0);
            if ($skorA > $skorB) {
                $data['id_pemenang'] = (int) $data['id_tim_a'];
            } elseif ($skorB > $skorA) {
                $data['id_pemenang'] = (int) $data['id_tim_b'];
            } else {
                $data['id_pemenang'] = null;
            }
        }
        return $data;
    }
}
