<?php
namespace App\Dao;

use App\Core\Database;
use PDO;

abstract class BaseDao {
    protected PDO $db;
    protected string $table;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function beginTransaction(): void {
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
        }
    }

    public function commit(): void {
        if ($this->db->inTransaction()) {
            $this->db->commit();
        }
    }

    public function rollBack(): void {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }

    public function findAll(): array {
        $stmt = $this->db->query("SELECT * FROM {$this->table}");
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Clamp pagination limit and offset to safe bounds for large tables.
     */
    protected function normalizeLimitOffset(int $limit, int $offset, int $defaultLimit = 50, int $maxLimit = 500): array {
        $safeLimit = $limit > 0 ? min($limit, $maxLimit) : $defaultLimit;
        $safeOffset = max(0, $offset);
        return [$safeLimit, $safeOffset];
    }

    /**
     * Bind named parameters with explicit PDO types so LIMIT/OFFSET work with native prepares.
     */
    protected function bindParams(\PDOStatement $stmt, array $params): void {
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : (is_null($value) ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue($key, $value, $type);
        }
    }
}
