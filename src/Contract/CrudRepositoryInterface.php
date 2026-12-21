<?php
namespace App\Contract;

/**
 * Kontrak CRUD lengkap untuk repository/DAO dengan dukungan transaksi.
 */
interface CrudRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface {
    public function beginTransaction(): void;

    public function commit(): void;

    public function rollBack(): void;
}
