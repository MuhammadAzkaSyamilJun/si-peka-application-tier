<?php
namespace App\Contract;

/**
 * Kontrak tulis dasar untuk layer repository/DAO (ISP).
 */
interface WritableRepositoryInterface {
    public function insert(array $data): int;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;
}
