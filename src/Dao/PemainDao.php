<?php
namespace App\Dao;

class PemainDao extends BaseDao {
    protected string $table = 'pemain';

    public function findAll(): array {
        return $this->findAllDetailed();
    }

    public function findAllDetailed(): array {
        $sql = "SELECT p.id AS id_pemain, p.id, p.id_tim, t.nama_tim, t.singkatan_tim,
                       p.nickname, p.nama_lengkap, p.role_ingame,
                       CASE WHEN p.is_inti = 1 THEN 'INTI' ELSE 'CADANGAN' END AS status_pemain,
                       p.is_inti
                FROM pemain p
                LEFT JOIN tim t ON p.id_tim = t.id
                ORDER BY p.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $sql = "SELECT p.id AS id_pemain, p.id, p.id_tim, t.nama_tim, t.singkatan_tim,
                       p.nickname, p.nama_lengkap, p.role_ingame,
                       CASE WHEN p.is_inti = 1 THEN 'INTI' ELSE 'CADANGAN' END AS status_pemain,
                       p.is_inti
                FROM pemain p
                LEFT JOIN tim t ON p.id_tim = t.id
                WHERE p.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function insert(array $data): int {
        $isInti = $this->resolveIsInti($data);
        $sql = "INSERT INTO pemain (id_tim, nickname, nama_lengkap, role_ingame, is_inti)
                VALUES (:id_tim, :nickname, :nama_lengkap, :role_ingame, :is_inti)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_tim'       => (int) $data['id_tim'],
            ':nickname'     => $data['nickname'],
            ':nama_lengkap' => $data['nama_lengkap'],
            ':role_ingame'  => $data['role_ingame'],
            ':is_inti'      => $isInti
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $isInti = $this->resolveIsInti($data);
        $sql = "UPDATE pemain
                SET id_tim = :id_tim, nickname = :nickname, nama_lengkap = :nama_lengkap,
                    role_ingame = :role_ingame, is_inti = :is_inti
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'           => $id,
            ':id_tim'       => (int) $data['id_tim'],
            ':nickname'     => $data['nickname'],
            ':nama_lengkap' => $data['nama_lengkap'],
            ':role_ingame'  => $data['role_ingame'],
            ':is_inti'      => $isInti
        ]);
    }

    private function resolveIsInti(array $data): int {
        if (isset($data['status_pemain'])) {
            return strtoupper((string) $data['status_pemain']) === 'CADANGAN' ? 0 : 1;
        }
        return isset($data['is_inti']) ? (int) (bool) $data['is_inti'] : 1;
    }
}
