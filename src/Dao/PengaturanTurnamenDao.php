<?php
namespace App\Dao;

use PDOException;
use Throwable;

/**
 * DAO untuk akses data tabel pengaturan_turnamen dan relasi cabang game / fase default.
 */
class PengaturanTurnamenDao extends BaseDao {
    protected string $table = 'pengaturan_turnamen';

    private const BASE_SELECT = "SELECT pt.id AS id_pengaturan, pt.*,
                                        pt.id_game AS id_cabang,
                                        cg.nama_game, cg.singkatan AS singkatan_game,
                                        cg.singkatan AS nama_cabang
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

    public function create(array $data): int {
        return $this->insert($data);
    }

    public function insert(array $data): int {
        $startedTransaction = !$this->db->inTransaction();
        if ($startedTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $sql = "INSERT INTO pengaturan_turnamen
                    (id_game, nama_turnamen, poin_menang, poin_seri, poin_kalah, bo_liga, bo_playoff, top_lolos_playoff, ws_host, ws_port)
                    VALUES (:id_game, :nama_turnamen, :poin_menang, :poin_seri, :poin_kalah, :bo_liga, :bo_playoff, :top_lolos_playoff, :ws_host, :ws_port)";
            $params = $this->buildWriteParams($data);
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $turnamenId = (int) $this->db->lastInsertId();

            $faseStmt = $this->db->prepare(
                "INSERT INTO fase_kompetisi (id_turnamen, nama_fase, tipe_fase, urutan, status)
                 VALUES (:id_turnamen, :nama_fase, :tipe_fase, :urutan, :status)"
            );
            $defaultFases = [
                [
                    'nama_fase' => 'Regular Season (Liga)',
                    'tipe_fase' => 'LIGA',
                    'urutan'    => 1,
                    'status'    => 'BELUM_MULAI',
                ],
                [
                    'nama_fase' => 'Playoffs (Upper & Lower Bracket)',
                    'tipe_fase' => 'KNOCKOUT',
                    'urutan'    => 2,
                    'status'    => 'BELUM_MULAI',
                ],
            ];

            $ligaFaseId = null;
            foreach ($defaultFases as $fase) {
                $faseStmt->execute([
                    ':id_turnamen' => $turnamenId,
                    ':nama_fase'   => $fase['nama_fase'],
                    ':tipe_fase'   => $fase['tipe_fase'],
                    ':urutan'      => $fase['urutan'],
                    ':status'      => $fase['status'],
                ]);
                if ($fase['tipe_fase'] === 'LIGA') {
                    $ligaFaseId = (int) $this->db->lastInsertId();
                }
            }

            // Seed active teams of the selected game into initial standings so the new tournament
            // is visible in GET /api/klasemen even before any matches are scheduled.
            if ($ligaFaseId !== null) {
                $seedStmt = $this->db->prepare(
                    "INSERT INTO klasemen (id_fase, id_tim, main, menang, kalah, game_win, game_lose, poin)
                     SELECT :id_fase, t.id, 0, 0, 0, 0, 0, 0
                     FROM tim t
                     WHERE t.id_game = :id_game AND t.active = 1"
                );
                $seedStmt->execute([
                    ':id_fase' => $ligaFaseId,
                    ':id_game' => $params[':id_game'],
                ]);
            }

            if ($startedTransaction) {
                $this->db->commit();
            }
            return $turnamenId;
        } catch (PDOException $e) {
            if ($startedTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[PengaturanTurnamenDao::insert] ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            if ($startedTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[PengaturanTurnamenDao::insert] ' . $e->getMessage());
            throw $e;
        }
    }

    public function hasPertandingan(int $idTurnamen): bool {
        $sql = "SELECT 1
                FROM pertandingan p
                JOIN fase_kompetisi fk ON p.id_fase = fk.id
                WHERE fk.id_turnamen = :id_turnamen
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_turnamen' => $idTurnamen]);
        return (bool) $stmt->fetchColumn();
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

    public function delete(int $id): bool {
        $startedTransaction = !$this->db->inTransaction();
        if ($startedTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $delKlasemen = $this->db->prepare(
                "DELETE k FROM klasemen k
                 JOIN fase_kompetisi fk ON k.id_fase = fk.id
                 WHERE fk.id_turnamen = :id_turnamen"
            );
            $delKlasemen->execute([':id_turnamen' => $id]);

            $delFase = $this->db->prepare("DELETE FROM fase_kompetisi WHERE id_turnamen = :id_turnamen");
            $delFase->execute([':id_turnamen' => $id]);

            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
            $ok = $stmt->execute([':id' => $id]);

            if ($startedTransaction) {
                $this->db->commit();
            }
            return $ok;
        } catch (PDOException $e) {
            if ($startedTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[PengaturanTurnamenDao::insert] ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            if ($startedTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[PengaturanTurnamenDao::insert] ' . $e->getMessage());
            throw $e;
        }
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
