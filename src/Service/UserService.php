<?php
namespace App\Service;

use App\Dao\UserDao;

class UserService extends BaseService {
    public function __construct() {
        $this->dao = new UserDao();
    }

    public function getAll(?string $keyword = null): array {
        return $this->dao->findAllDetailed($keyword);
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
