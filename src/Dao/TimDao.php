<?php
namespace App\Dao;

class TimDao extends BaseDao {
    protected string $table = 'tim';

    public function findAll(): array {
        return $this->findAllDetailed();
    }

    public function findAllDetailed(int $limit = 500, int $offset = 0, ?string $search = null): array {
        $whereSql = '';
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $kw = '%' . trim($search) . '%';
            $whereSql = "WHERE t.nama_tim LIKE :kw1 OR t.singkatan_tim LIKE :kw2 OR t.kapten LIKE :kw3";
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
        }

        $sql = "SELECT t.id AS id_tim, t.id,
                       t.id_game AS id_cabang, t.id_game,
                       cg.singkatan AS nama_cabang, cg.singkatan AS singkatan_game, cg.nama_game,
                       t.nama_tim,
                       t.singkatan_tim AS tag, t.singkatan_tim,
                       t.kapten AS nama_kapten, t.kapten,
                       t.kontak, t.status_bayar, t.active
                FROM tim t
                LEFT JOIN cabang_game cg ON t.id_game = cg.id
                {$whereSql}
                ORDER BY t.id DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', max(1, min(2000, $limit)), \PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $sql = "SELECT t.id AS id_tim, t.id,
                       t.id_game AS id_cabang, t.id_game,
                       cg.singkatan AS nama_cabang, cg.singkatan AS singkatan_game, cg.nama_game,
                       t.nama_tim,
                       t.singkatan_tim AS tag, t.singkatan_tim,
                       t.kapten AS nama_kapten, t.kapten,
                       t.kontak, t.status_bayar, t.active
                FROM tim t
                LEFT JOIN cabang_game cg ON t.id_game = cg.id
                WHERE t.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function insert(array $data): int {
        $sql = "INSERT INTO tim (id_game, nama_tim, singkatan_tim, kapten, kontak, status_bayar, active)
                VALUES (:id_game, :nama_tim, :singkatan_tim, :kapten, :kontak, :status_bayar, :active)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_game'       => (int) ($data['id_cabang'] ?? $data['id_game']),
            ':nama_tim'      => $data['nama_tim'],
            ':singkatan_tim' => strtoupper((string) ($data['tag'] ?? $data['singkatan_tim'])),
            ':kapten'        => $data['nama_kapten'] ?? $data['kapten'],
            ':kontak'        => $data['kontak'],
            ':status_bayar'  => strtoupper((string) ($data['status_bayar'] ?? 'BELUM_LUNAS')),
            ':active'        => isset($data['active']) ? (int) (bool) $data['active'] : 1
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $sql = "UPDATE tim
                SET id_game = :id_game, nama_tim = :nama_tim, singkatan_tim = :singkatan_tim,
                    kapten = :kapten, kontak = :kontak, status_bayar = :status_bayar, active = :active
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'            => $id,
            ':id_game'       => (int) ($data['id_cabang'] ?? $data['id_game']),
            ':nama_tim'      => $data['nama_tim'],
            ':singkatan_tim' => strtoupper((string) ($data['tag'] ?? $data['singkatan_tim'])),
            ':kapten'        => $data['nama_kapten'] ?? $data['kapten'],
            ':kontak'        => $data['kontak'],
            ':status_bayar'  => strtoupper((string) ($data['status_bayar'] ?? 'BELUM_LUNAS')),
            ':active'        => isset($data['active']) ? (int) (bool) $data['active'] : 1
        ]);
    }
}
