<?php
namespace App\Dao;

use App\Contract\CrudRepositoryInterface;

/**
 * DAO untuk akses data tabel pertandingan dengan dukungan pagination untuk dataset besar.
 */
class PertandinganDao extends BaseDao implements CrudRepositoryInterface {
    protected string $table = 'pertandingan';

    private const BASE_SELECT = "SELECT p.id AS id_pertandingan, p.*,
                                        fk.nama_fase, fk.tipe_fase, fk.id_turnamen,
                                        pt.nama_turnamen,
                                        ta.nama_tim AS nama_tim_a, ta.singkatan_tim AS singkatan_tim_a,
                                        tb.nama_tim AS nama_tim_b, tb.singkatan_tim AS singkatan_tim_b,
                                        tp.nama_tim AS nama_pemenang
                                 FROM pertandingan p";

    private const BASE_JOINS = "JOIN fase_kompetisi fk ON p.id_fase = fk.id
                                JOIN pengaturan_turnamen pt ON fk.id_turnamen = pt.id
                                JOIN tim ta ON p.id_tim_a = ta.id
                                JOIN tim tb ON p.id_tim_b = tb.id
                                LEFT JOIN tim tp ON p.id_pemenang = tp.id";

    public function findAllDetailed(
        int $limit = 50,
        int $offset = 0,
        ?int $idFase = null,
        ?int $idTurnamen = null,
        ?string $status = null,
        ?string $keyword = null
    ): array {
        [$limit, $offset] = $this->normalizeLimitOffset($limit, $offset, 50);
        $params = [
            ':limit'  => $limit,
            ':offset' => $offset,
        ];

        $trimmedKeyword = $keyword !== null ? trim($keyword) : '';
        $hasCrossTableFilter = ($idTurnamen !== null && $idTurnamen > 0) || $trimmedKeyword !== '';

        // Use a deferred join on the primary key index when filtering only on pertandingan columns
        // so pagination stays fast across 500k+ rows.
        if (!$hasCrossTableFilter) {
            $subConditions = [];
            if ($idFase !== null && $idFase > 0) {
                $subConditions[] = 'id_fase = :id_fase';
                $params[':id_fase'] = $idFase;
            }
            if ($status !== null && trim($status) !== '') {
                $subConditions[] = 'status_match = :status_match';
                $params[':status_match'] = strtoupper(trim($status));
            }
            $subWhere = $subConditions ? ('WHERE ' . implode(' AND ', $subConditions)) : '';

            $sql = "SELECT p.id AS id_pertandingan, p.*,
                           fk.nama_fase, fk.tipe_fase, fk.id_turnamen,
                           pt.nama_turnamen,
                           ta.nama_tim AS nama_tim_a, ta.singkatan_tim AS singkatan_tim_a,
                           tb.nama_tim AS nama_tim_b, tb.singkatan_tim AS singkatan_tim_b,
                           tp.nama_tim AS nama_pemenang
                    FROM (
                        SELECT id
                        FROM pertandingan
                        {$subWhere}
                        ORDER BY id DESC
                        LIMIT :limit OFFSET :offset
                    ) sub
                    JOIN pertandingan p ON p.id = sub.id
                    " . self::BASE_JOINS . "
                    ORDER BY p.id DESC";
        } else {
            $conditions = [];
            if ($idFase !== null && $idFase > 0) {
                $conditions[] = 'p.id_fase = :id_fase';
                $params[':id_fase'] = $idFase;
            }
            if ($idTurnamen !== null && $idTurnamen > 0) {
                $conditions[] = 'fk.id_turnamen = :id_turnamen';
                $params[':id_turnamen'] = $idTurnamen;
            }
            if ($status !== null && trim($status) !== '') {
                $conditions[] = 'p.status_match = :status_match';
                $params[':status_match'] = strtoupper(trim($status));
            }
            if ($trimmedKeyword !== '') {
                $needle = '%' . $trimmedKeyword . '%';
                $conditions[] = '(p.kode_match LIKE :q1 OR p.babak LIKE :q2 OR ta.nama_tim LIKE :q3 OR tb.nama_tim LIKE :q4)';
                $params[':q1'] = $needle;
                $params[':q2'] = $needle;
                $params[':q3'] = $needle;
                $params[':q4'] = $needle;
            }
            $where = 'WHERE ' . implode(' AND ', $conditions);
            $sql = self::BASE_SELECT . ' ' . self::BASE_JOINS . " {$where} ORDER BY p.id DESC LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $sql = self::BASE_SELECT . ' ' . self::BASE_JOINS . ' WHERE p.id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsByTurnamen(int $idTurnamen): bool {
        $sql = "SELECT 1
                FROM pertandingan p
                JOIN fase_kompetisi fk ON p.id_fase = fk.id
                WHERE fk.id_turnamen = :id_turnamen
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_turnamen' => $idTurnamen]);
        return (bool) $stmt->fetchColumn();
    }

    public function insert(array $data): int {
        $sql = "INSERT INTO pertandingan
                (id_fase, kode_match, babak, tanggal, waktu, id_tim_a, id_tim_b, skor_a, skor_b, best_of, status_match, id_pemenang)
                VALUES (:id_fase, :kode_match, :babak, :tanggal, :waktu, :id_tim_a, :id_tim_b, :skor_a, :skor_b, :best_of, :status_match, :id_pemenang)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->buildWriteParams($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $sql = "UPDATE pertandingan
                SET id_fase = :id_fase,
                    kode_match = :kode_match,
                    babak = :babak,
                    tanggal = :tanggal,
                    waktu = :waktu,
                    id_tim_a = :id_tim_a,
                    id_tim_b = :id_tim_b,
                    skor_a = :skor_a,
                    skor_b = :skor_b,
                    best_of = :best_of,
                    status_match = :status_match,
                    id_pemenang = :id_pemenang
                WHERE id = :id";
        $params = $this->buildWriteParams($data);
        $params[':id'] = $id;
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    private function buildWriteParams(array $data): array {
        return [
            ':id_fase'      => (int) $data['id_fase'],
            ':kode_match'   => $data['kode_match'],
            ':babak'        => $data['babak'],
            ':tanggal'      => $data['tanggal'],
            ':waktu'        => $data['waktu'],
            ':id_tim_a'     => (int) $data['id_tim_a'],
            ':id_tim_b'     => (int) $data['id_tim_b'],
            ':skor_a'       => (int) ($data['skor_a'] ?? 0),
            ':skor_b'       => (int) ($data['skor_b'] ?? 0),
            ':best_of'      => (int) ($data['best_of'] ?? 3),
            ':status_match' => strtoupper($data['status_match'] ?? 'TERJADWAL'),
            ':id_pemenang'  => isset($data['id_pemenang']) && $data['id_pemenang'] !== '' ? (int) $data['id_pemenang'] : null,
        ];
    }
}
