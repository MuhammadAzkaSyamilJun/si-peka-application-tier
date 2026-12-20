<?php
namespace App\Service;

use App\Dao\KategoriKasDao;

class KategoriKasService extends BaseService {
    public function __construct() {
        $this->dao = new KategoriKasDao();
    }

    public function create(array $data): int {
        return $this->dao->insert($data);
    }

    public function update(int $id, array $data): bool {
        return $this->dao->update($id, $data);
    }
}