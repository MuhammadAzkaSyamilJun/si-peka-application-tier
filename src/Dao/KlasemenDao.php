<?php
namespace App\Dao;

use App\Contract\CrudRepositoryInterface;

/**
 * DAO untuk akses data tabel klasemen dan pengambilan aturan poin turnamen.
 */
class KlasemenDao extends BaseDao implements CrudRepositoryInterface {
    protected string $table = 'klasemen';

    private const BASE_SELECT = "SELECT k.id AS id_klasemen, k.*,
                                        (k.menang * pt.poin_menang) AS poin_hitung,
                                        fk.nama_fase, fk.tipe_fase, fk.id_turnamen,
                                        pt.nama_turnamen, pt.poin_menang, pt.top_lolos_playoff,
                                        t.nama_tim, t.singkatan_tim, t.singkatan_tim AS tag
                                 FROM klasemen k
                                 JOIN fase_kompetisi fk ON k.id_fase = fk.id
                                 JOIN pengaturan_turnamen pt ON fk.id_turnamen = pt.id
                                 JOIN tim t ON k.id_tim = t.id";

    public function findAllDetailed(
        int $limit = 100,
        int $offset = 0,
        ?int $idFase = null,
        ?int $idTurnamen = null
    ): array {
        [$limit, $offset] = $this->normalizeLimitOffset($limit, $offset, 100);
        $conditions = [];
        $params = [
            ':limit'  => $limit,
            ':offset' => $offset,
        ];

        if ($idFase !== null && $idFase > 0) {
            $conditions[] = 'k.id_fase = :id_fase';
            $params[':id_fase'] = $idFase;
        }
        if ($idTurnamen !== null && $idTurnamen > 0) {
            $conditions[] = 'fk.id_turnamen = :id_turnamen';
            $params[':id_turnamen'] = $idTurnamen;
        }

        $where = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';
        $sql = self::BASE_SELECT . " {$where}
                ORDER BY k.id_fase ASC, k.poin DESC, k.net_game_win DESC, k.game_win DESC, k.id ASC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $sql = self::BASE_SELECT . ' WHERE k.id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findPoinMenangByFase(int $idFase): int {
        $sql = "SELECT pt.poin_menang
                FROM fase_kompetisi fk
                JOIN pengaturan_turnamen pt ON fk.id_turnamen = pt.id
                WHERE fk.id = :id_fase
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_fase' => $idFase]);
        $row = $stmt->fetch();
        return $row ? (int) $row['poin_menang'] : 1;
    }

    public function insert(array $data): int {
        // net_game_win adalah generated column (game_win - game_lose), jangan diisi manual
        $sql = "INSERT INTO klasemen (id_fase, id_tim, main, menang, kalah, game_win, game_lose, poin)
                VALUES (:id_fase, :id_tim, :main, :menang, :kalah, :game_win, :game_lose, :poin)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->buildWriteParams($data));
        return (int) $this->db->lastInsertId();
    }

    public function seedByGameForFase(int $idFase, int $idGame): int {
        $sql = "INSERT INTO klasemen (id_fase, id_tim, main, menang, kalah, game_win, game_lose, poin)
                SELECT :id_fase, t.id, 0, 0, 0, 0, 0, 0
                FROM tim t
                WHERE t.id_game = :id_game AND t.active = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_fase' => $idFase,
            ':id_game' => $idGame,
        ]);
        return $stmt->rowCount();
    }

    public function deleteByTurnamen(int $idTurnamen): bool {
        $sql = "DELETE k FROM klasemen k
                JOIN fase_kompetisi fk ON k.id_fase = fk.id
                WHERE fk.id_turnamen = :id_turnamen";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id_turnamen' => $idTurnamen]);
    }

    public function update(int $id, array $data): bool {
        $sql = "UPDATE klasemen
                SET id_fase = :id_fase,
                    id_tim = :id_tim,
                    main = :main,
                    menang = :menang,
                    kalah = :kalah,
                    game_win = :game_win,
                    game_lose = :game_lose,
                    poin = :poin
                WHERE id = :id";
        $params = $this->buildWriteParams($data);
        $params[':id'] = $id;
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    private function buildWriteParams(array $data): array {
        return [
            ':id_fase'   => (int) $data['id_fase'],
            ':id_tim'    => (int) $data['id_tim'],
            ':main'      => (int) ($data['main'] ?? 0),
            ':menang'    => (int) ($data['menang'] ?? 0),
            ':kalah'     => (int) ($data['kalah'] ?? 0),
            ':game_win'  => (int) ($data['game_win'] ?? 0),
            ':game_lose' => (int) ($data['game_lose'] ?? 0),
            ':poin'      => (int) ($data['poin'] ?? 0),
        ];
    }
}
