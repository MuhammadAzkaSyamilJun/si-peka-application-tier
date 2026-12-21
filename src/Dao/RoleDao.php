<?php
namespace App\Dao;

class RoleDao extends BaseDao {
    protected string $table = 'role';

    public function findAll(): array {
        $sql = "SELECT id AS id_role, id, nama_role, akses_kas, deskripsi
                FROM role
                ORDER BY id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $sql = "SELECT id AS id_role, id, nama_role, akses_kas, deskripsi
                FROM role
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function insert(array $data): int {
        $sql = "INSERT INTO role (nama_role, akses_kas, deskripsi) VALUES (:nama_role, :akses_kas, :deskripsi)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nama_role' => $data['nama_role'],
            ':akses_kas' => isset($data['akses_kas']) ? (int) (bool) $data['akses_kas'] : 0,
            ':deskripsi' => $data['deskripsi'] ?? null
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $sql = "UPDATE role SET nama_role = :nama_role, akses_kas = :akses_kas, deskripsi = :deskripsi WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'        => $id,
            ':nama_role' => $data['nama_role'],
            ':akses_kas' => isset($data['akses_kas']) ? (int) (bool) $data['akses_kas'] : 0,
            ':deskripsi' => $data['deskripsi'] ?? null
        ]);
    }
}
