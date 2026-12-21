<?php
namespace App\Dao;

use App\Contract\CrudRepositoryInterface;

/**
 * DAO untuk akses data tabel pengaturan_turnamen (SRP: khusus tabel pengaturan_turnamen).
 */
class PengaturanTurnamenDao extends BaseDao implements CrudRepositoryInterface {
    protected string $table = 'pengaturan_turnamen';

    private const BASE_SELECT = "SELECT pt.id AS id_pengaturan, pt.*,
                                        pt.id_game AS id_cabang,
                                        pt.top_lolos_playoff AS top_playoff,
                                        cg.nama_game, cg.singkatan AS singkatan_game,
                                        cg.singkatan AS nama_cabang,
                                        (SELECT fk.nama_fase
                                         FROM fase_kompetisi fk
                                         WHERE fk.id_turnamen = pt.id AND fk.tipe_fase = 'KNOCKOUT'
                                         ORDER BY fk.urutan ASC, fk.id ASC
                                         LIMIT 1) AS knockout_nama_fase
                                 FROM pengaturan_turnamen pt
                                 JOIN cabang_game cg ON pt.id_game = cg.id";

    public function findAllDetailed(int $limit = 100, int $offset = 0, ?int $idGame = null): array {
        [$limit, $offset] = $this->normalizeLimitOffset($limit, $offset, 100);
        $params = [
            ':limit'  => $limit,
            ':offset' => $offset,
        ];
        $where = '';
        if ($idGame !== null && $idGame > 0) {
            $where = 'WHERE pt.id_game = :id_game';
            $params[':id_game'] = $idGame;
        }

        $sql = self::BASE_SELECT . " {$where} ORDER BY pt.id ASC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $sql = self::BASE_SELECT . " WHERE pt.id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findFirstId(): ?int {
        $val = $this->db->query("SELECT id FROM pengaturan_turnamen ORDER BY id ASC LIMIT 1")->fetchColumn();
        return $val !== false ? (int) $val : null;
    }

    public function findGameIdByCode(string $kodeGame): ?int {
        $stmt = $this->db->prepare("SELECT id FROM cabang_game WHERE UPPER(singkatan) = :kode LIMIT 1");
        $stmt->execute([':kode' => strtoupper(trim($kodeGame))]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (int) $val : null;
    }

    public function create(array $data): int {
        return $this->insert($data);
    }

    public function insert(array $data): int {
        $sql = "INSERT INTO pengaturan_turnamen
                (id_game, nama_turnamen, poin_menang, poin_seri, poin_kalah, bo_liga, bo_playoff, top_lolos_playoff, ws_host, ws_port)
                VALUES (:id_game, :nama_turnamen, :poin_menang, :poin_seri, :poin_kalah, :bo_liga, :bo_playoff, :top_lolos_playoff, :ws_host, :ws_port)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->buildWriteParams($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $sql = "UPDATE pengaturan_turnamen
                SET id_game = :id_game,
                    nama_turnamen = :nama_turnamen,
                    poin_menang = :poin_menang,
                    poin_seri = :poin_seri,
                    poin_kalah = :poin_kalah,
                    bo_liga = :bo_liga,
                    bo_playoff = :bo_playoff,
                    top_lolos_playoff = :top_lolos_playoff,
                    ws_host = :ws_host,
                    ws_port = :ws_port
                WHERE id = :id";
        $params = $this->buildWriteParams($data);
        $params[':id'] = $id;
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    private function buildWriteParams(array $data): array {
        $wsHost = trim((string) ($data['ws_host'] ?? ''));
        return [
            ':id_game'           => (int) ($data['id_game'] ?? $data['id_cabang']),
            ':nama_turnamen'     => trim((string) $data['nama_turnamen']),
            ':poin_menang'       => (int) ($data['poin_menang'] ?? 1),
            ':poin_seri'         => (int) ($data['poin_seri'] ?? 0),
            ':poin_kalah'        => (int) ($data['poin_kalah'] ?? 0),
            ':bo_liga'           => (int) ($data['bo_liga'] ?? 3),
            ':bo_playoff'        => (int) ($data['bo_playoff'] ?? 5),
            ':top_lolos_playoff' => (int) ($data['top_lolos_playoff'] ?? 4),
            ':ws_host'           => $wsHost !== '' ? $wsHost : '127.0.0.1',
            ':ws_port'           => (int) ($data['ws_port'] ?? 3000),
        ];
    }
}
