<?php
namespace App\Dao;

class UserDao extends BaseDao {
    protected string $table = 'user';

    public function findAll(): array {
        return $this->findAllDetailed();
    }

    public function search(string $keyword): array {
        return $this->findAllDetailed($keyword);
    }

    public function findAllDetailed(?string $keyword = null): array {
        $where = '';
        $params = [];
        if ($keyword !== null && trim($keyword) !== '') {
            $needle = '%' . trim($keyword) . '%';
            $where = "WHERE u.username LIKE :q1 OR u.nama LIKE :q2 OR u.email LIKE :q3 OR r.nama_role LIKE :q4";
            $params = [':q1' => $needle, ':q2' => $needle, ':q3' => $needle, ':q4' => $needle];
        }
        $sql = "SELECT u.id AS id_user, u.id, u.id_role, r.nama_role, r.akses_kas,
                       u.username, u.nama AS nama_lengkap, u.nama, u.email, u.active
                FROM user u
                LEFT JOIN role r ON u.id_role = r.id
                {$where}
                ORDER BY u.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $sql = "SELECT u.id AS id_user, u.id, u.id_role, r.nama_role, r.akses_kas,
                       u.username, u.nama AS nama_lengkap, u.nama, u.email, u.active
                FROM user u
                LEFT JOIN role r ON u.id_role = r.id
                WHERE u.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function insert(array $data): int {
        $rawPass = (string) $data['password'];
        $algo = password_get_info($rawPass)['algo'] ?? null;
        $passwordHash = ($algo !== null && $algo !== 0) ? $rawPass : password_hash($rawPass, PASSWORD_BCRYPT);
        $nama = $data['nama_lengkap'] ?? $data['nama'] ?? '';

        $sql = "INSERT INTO user (id_role, username, password, nama, email, active)
                VALUES (:id_role, :username, :password, :nama, :email, :active)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_role'  => (int) $data['id_role'],
            ':username' => $data['username'],
            ':password' => $passwordHash,
            ':nama'     => $nama,
            ':email'    => $data['email'] ?? null,
            ':active'   => isset($data['active']) ? (int) (bool) $data['active'] : 1
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $nama = $data['nama_lengkap'] ?? $data['nama'] ?? '';
        $params = [
            ':id'       => $id,
            ':id_role'  => (int) $data['id_role'],
            ':username' => $data['username'],
            ':nama'     => $nama,
            ':email'    => $data['email'] ?? null,
            ':active'   => isset($data['active']) ? (int) (bool) $data['active'] : 1
        ];
        if (isset($data['password']) && trim((string) $data['password']) !== '') {
            $rawPass = (string) $data['password'];
            $algo = password_get_info($rawPass)['algo'] ?? null;
            $params[':password'] = ($algo !== null && $algo !== 0) ? $rawPass : password_hash($rawPass, PASSWORD_BCRYPT);
            $sql = "UPDATE user
                    SET id_role = :id_role, username = :username, password = :password,
                        nama = :nama, email = :email, active = :active
                    WHERE id = :id";
        } else {
            $sql = "UPDATE user
                    SET id_role = :id_role, username = :username,
                        nama = :nama, email = :email, active = :active
                    WHERE id = :id";
        }
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
}
