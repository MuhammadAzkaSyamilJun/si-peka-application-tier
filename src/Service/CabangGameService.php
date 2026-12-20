<?php
namespace App\Service;

use App\Dao\CabangGameDao;

class CabangGameService extends BaseService {
    public function __construct() {
        $this->dao = new CabangGameDao();
    }

    public function create(array $data): int {
        return $this->dao->insert($data);
    }

    public function update(int $id, array $data): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        return $this->dao->update($id, $data);
    }

    public function delete(int $id): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        return $this->dao->delete($id);
    }
}
