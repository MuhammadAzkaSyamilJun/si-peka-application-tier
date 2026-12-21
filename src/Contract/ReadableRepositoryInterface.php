<?php
namespace App\Contract;

/**
 * Kontrak baca dasar untuk layer repository/DAO (ISP).
 */
interface ReadableRepositoryInterface {
    public function findById(int $id): ?array;
}
