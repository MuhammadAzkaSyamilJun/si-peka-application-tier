<?php
namespace App\Dao;

use App\Contract\CrudRepositoryInterface;

/**
 * DAO untuk akses data tabel fase_kompetisi.
 */
class FaseKompetisiDao extends BaseDao implements CrudRepositoryInterface {
    protected string $table = 'fase_kompetisi';

    private const BASE_SELECT = "SELECT fk.id AS id_fase, fk.*,
                                        pt.nama_turnamen, cg.nama_game, cg.singkatan AS singkatan_game
                                 FROM fase_kompetisi fk
                                 JOIN pengaturan_turnamen pt ON fk.id_turnamen = pt.id
                                 JOIN cabang_game cg ON pt.id_game = cg.id";

    public function findAllDetailed(
        int $limit = 100,
        int $offset = 0,
        ?int $idTurnamen = null,
        ?string $tipeFase = null,
        ?string $status = null
    ): array {
        [$limit, $offset] = $this->normalizeLimitOffset($limit, $offset, 100);
        $conditions = [];
        $params = [
            ':limit'  => $limit,
            ':offset' => $offset,
        ];

        if ($idTurnamen !== null && $idTurnamen > 0) {
            $conditions[] = 'fk.id_turnamen = :id_turnamen';
            $params[':id_turnamen'] = $idTurnamen;
        }
        if ($tipeFase !== null && trim($tipeFase) !== '') {
            $conditions[] = 'fk.tipe_fase = :tipe_fase';
            $params[':tipe_fase'] = strtoupper(trim($tipeFase));
        }
        if ($status !== null && trim($status) !== '') {
            $conditions[] = 'fk.status = :status';
            $params[':status'] = strtoupper(trim($status));
        }

        $where = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';
        $sql = self::BASE_SELECT . " {$where} ORDER BY fk.id_turnamen ASC, fk.urutan ASC, fk.id ASC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $sql = self::BASE_SELECT . " WHERE fk.id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function insert(array $data): int {
        $sql = "INSERT INTO fase_kompetisi (id_turnamen, nama_fase, tipe_fase, urutan, status)
                VALUES (:id_turnamen, :nama_fase, :tipe_fase, :urutan, :status)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_turnamen' => (int) $data['id_turnamen'],
            ':nama_fase'   => $data['nama_fase'],
            ':tipe_fase'   => strtoupper($data['tipe_fase']),
            ':urutan'      => (int) ($data['urutan'] ?? 1),
            ':status'      => strtoupper($data['status'] ?? 'BELUM_MULAI'),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $sql = "UPDATE fase_kompetisi
                SET id_turnamen = :id_turnamen,
                    nama_fase = :nama_fase,
                    tipe_fase = :tipe_fase,
                    urutan = :urutan,
                    status = :status
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'          => $id,
            ':id_turnamen' => (int) $data['id_turnamen'],
            ':nama_fase'   => $data['nama_fase'],
            ':tipe_fase'   => strtoupper($data['tipe_fase']),
            ':urutan'      => (int) ($data['urutan'] ?? 1),
            ':status'      => strtoupper($data['status'] ?? 'BELUM_MULAI'),
        ]);
    }

    public function deleteByTurnamen(int $idTurnamen): bool {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id_turnamen = :id_turnamen");
        return $stmt->execute([':id_turnamen' => $idTurnamen]);
    }
}
