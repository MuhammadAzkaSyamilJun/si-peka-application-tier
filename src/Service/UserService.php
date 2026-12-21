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
        if (isset($data['password']) && trim((string) $data['password']) !== '') {
            $data['password'] = password_hash((string) $data['password'], PASSWORD_BCRYPT);
        }
        $id = $this->dao->insert($data);
        $this->broadcastRealtime('user:created', $this->dao->findById($id) ?? ['id' => $id]);
        return $id;
    }

    public function update(int $id, array $data): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        if (isset($data['password']) && trim((string) $data['password']) !== '') {
            $data['password'] = password_hash((string) $data['password'], PASSWORD_BCRYPT);
        } else {
            unset($data['password']);
        }
        $ok = $this->dao->update($id, $data);
        if ($ok) {
            $this->broadcastRealtime('user:updated', $this->dao->findById($id) ?? ['id' => $id]);
        }
        return $ok;
    }

    public function delete(int $id): bool {
        if (!$this->dao->findById($id)) {
            return false;
        }
        $ok = $this->dao->delete($id);
        if ($ok) {
            $this->broadcastRealtime('user:deleted', ['id' => $id]);
        }
        return $ok;
    }
}
