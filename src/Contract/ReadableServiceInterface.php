<?php
namespace App\Contract;

/**
 * Kontrak baca dasar untuk layer Service (ISP).
 */
interface ReadableServiceInterface {
    public function getById(int $id): ?array;
}
