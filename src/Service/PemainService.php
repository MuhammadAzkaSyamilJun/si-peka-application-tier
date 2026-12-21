<?php
namespace App\Service;

use App\Dao\PemainDao;

class PemainService extends BaseService {
    public function __construct(?PemainDao $dao = null) {
        $this->dao = $dao ?? new PemainDao();
    }

    public function getAll(int $limit = 500, int $offset = 0, ?string $search = null): array {
        return $this->dao->findAllDetailed($limit, $offset, $search);
    }

    public function create(array $data): int {
        $id = $this->dao->insert($data);
        $this->broadcastRealtime('pemain:created', $this->dao->findById($id) ?? ['id' => $id]);
        return $id;
    }

    public function update(int $id, array $data): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        $ok = $this->dao->update($id, $data);
        if ($ok) {
            $this->broadcastRealtime('pemain:updated', $this->dao->findById($id) ?? ['id' => $id]);
        }
        return $ok;
    }

    public function delete(int $id): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        $ok = $this->dao->delete($id);
        if ($ok) {
            $this->broadcastRealtime('pemain:deleted', ['id' => $id]);
        }
        return $ok;
    }
}
