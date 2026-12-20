<?php
namespace App\Service;

use App\Dao\CabangGameDao;

class CabangGameService extends BaseService {
    public function __construct() {
        $this->dao = new CabangGameDao();
    }

    public function create(array $data): int {
        $id = $this->dao->insert($data);
        $this->broadcastRealtime('cabang_game:created', $this->dao->findById($id) ?? ['id' => $id]);
        return $id;
    }

    public function update(int $id, array $data): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        $ok = $this->dao->update($id, $data);
        if ($ok) {
            $this->broadcastRealtime('cabang_game:updated', $this->dao->findById($id) ?? ['id' => $id]);
        }
        return $ok;
    }

    public function delete(int $id): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        $ok = $this->dao->delete($id);
        if ($ok) {
            $this->broadcastRealtime('cabang_game:deleted', ['id' => $id]);
        }
        return $ok;
    }
}
