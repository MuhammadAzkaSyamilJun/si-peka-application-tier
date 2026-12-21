<?php
namespace App\Service;

use App\Dao\TimDao;

class TimService extends BaseService {
    public function __construct(?TimDao $dao = null) {
        $this->dao = $dao ?? new TimDao();
    }

    public function getAll(int $limit = 500, int $offset = 0, ?string $search = null): array {
        return $this->dao->findAllDetailed($limit, $offset, $search);
    }

    public function create(array $data): int {
        $id = $this->dao->insert($data);
        $this->broadcastRealtime('tim:created', $this->dao->findById($id) ?? ['id' => $id]);
        return $id;
    }

    public function update(int $id, array $data): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        $ok = $this->dao->update($id, $data);
        if ($ok) {
            $this->broadcastRealtime('tim:updated', $this->dao->findById($id) ?? ['id' => $id]);
        }
        return $ok;
    }

    public function delete(int $id): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        $ok = $this->dao->delete($id);
        if ($ok) {
            $this->broadcastRealtime('tim:deleted', ['id' => $id]);
        }
        return $ok;
    }
}
