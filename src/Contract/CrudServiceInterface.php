<?php
namespace App\Contract;

/**
 * Kontrak CRUD lengkap untuk layer Service (ISP & DIP).
 */
interface CrudServiceInterface extends ReadableServiceInterface {
    public function create(array $data): int;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;
}
