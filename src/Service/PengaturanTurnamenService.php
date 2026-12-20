<?php
namespace App\Service;

use App\Contract\CrudRepositoryInterface;
use App\Contract\CrudServiceInterface;
use App\Dao\FaseKompetisiDao;
use App\Dao\KlasemenDao;
use App\Dao\PengaturanTurnamenDao;
use App\Dao\PertandinganDao;
use InvalidArgumentException;
use PDOException;
use Throwable;

/**
 * Service untuk logika bisnis, validasi, dan orkestrasi transaksi Pengaturan Turnamen.
 */
class PengaturanTurnamenService extends BaseService implements CrudServiceInterface {
    private const DEFAULT_FASES = [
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

    private FaseKompetisiDao $faseDao;
    private KlasemenDao $klasemenDao;
    private PertandinganDao $pertandinganDao;

    public function __construct(
        ?CrudRepositoryInterface $dao = null,
        ?FaseKompetisiDao $faseDao = null,
        ?KlasemenDao $klasemenDao = null,
        ?PertandinganDao $pertandinganDao = null
    ) {
        $this->dao = $dao ?? new PengaturanTurnamenDao();
        $this->faseDao = $faseDao ?? new FaseKompetisiDao();
        $this->klasemenDao = $klasemenDao ?? new KlasemenDao();
        $this->pertandinganDao = $pertandinganDao ?? new PertandinganDao();
    }

    public function getAll(int $limit = 100, int $offset = 0, ?int $idGame = null): array {
        return $this->dao->findAllDetailed($limit, $offset, $idGame);
    }

    public function getFirstId(): ?int {
        return $this->dao->findFirstId();
    }

    public function create(array $data, ?array $defaultFases = null): int {
        $this->validatePayload($data);
        $fases = $defaultFases ?? self::DEFAULT_FASES;
        $idGame = (int) ($data['id_game'] ?? $data['id_cabang']);

        $this->dao->beginTransaction();
        try {
            $turnamenId = $this->dao->insert($data);

            $ligaFaseId = null;
            foreach ($fases as $fase) {
                $faseId = $this->faseDao->insert([
                    'id_turnamen' => $turnamenId,
                    'nama_fase'   => $fase['nama_fase'],
                    'tipe_fase'   => $fase['tipe_fase'],
                    'urutan'      => $fase['urutan'] ?? 1,
                    'status'      => $fase['status'] ?? 'BELUM_MULAI',
                ]);
                if (strtoupper((string) $fase['tipe_fase']) === 'LIGA' && $ligaFaseId === null) {
                    $ligaFaseId = $faseId;
                }
            }

            if ($ligaFaseId !== null) {
                $this->klasemenDao->seedByGameForFase($ligaFaseId, $idGame);
            }

            $this->dao->commit();
        } catch (PDOException $e) {
            $this->dao->rollBack();
            error_log('[PengaturanTurnamenService::create] ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            $this->dao->rollBack();
            error_log('[PengaturanTurnamenService::create] ' . $e->getMessage());
            throw $e;
        }

        $this->broadcastRealtime('PENGATURAN_UPDATED', ['action' => 'CREATE', 'id' => $turnamenId]);
        $this->broadcastRealtime('FASE_UPDATED', ['action' => 'CREATE', 'id_turnamen' => $turnamenId]);
        $this->broadcastRealtime('KLASEMEN_UPDATED', ['action' => 'CREATE', 'id_turnamen' => $turnamenId]);
        return $turnamenId;
    }

    public function hasPertandingan(int $id): bool {
        if ($id <= 0) {
            return false;
        }
        return $this->pertandinganDao->existsByTurnamen($id);
    }

    public function update(int $id, array $data): bool {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID pengaturan turnamen harus lebih besar dari 0');
        }
        $existing = $this->dao->findById($id);
        if (!$existing) {
            return false;
        }

        $merged = array_merge($existing, $data);
        $this->validatePayload($merged);

        try {
            $ok = $this->dao->update($id, $merged);
        } catch (PDOException $e) {
            error_log('[PengaturanTurnamenService::update] ' . $e->getMessage());
            throw $e;
        }

        if ($ok) {
            $this->broadcastRealtime('PENGATURAN_UPDATED', ['action' => 'UPDATE', 'id' => $id]);
        }
        return $ok;
    }

    public function delete(int $id): bool {
        if ($id <= 0 || !$this->dao->findById($id)) {
            return false;
        }

        $this->dao->beginTransaction();
        try {
            $this->klasemenDao->deleteByTurnamen($id);
            $this->faseDao->deleteByTurnamen($id);
            $ok = $this->dao->delete($id);
            $this->dao->commit();
        } catch (PDOException $e) {
            $this->dao->rollBack();
            error_log('[PengaturanTurnamenService::delete] ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            $this->dao->rollBack();
            error_log('[PengaturanTurnamenService::delete] ' . $e->getMessage());
            throw $e;
        }

        if ($ok) {
            $this->broadcastRealtime('PENGATURAN_UPDATED', ['action' => 'DELETE', 'id' => $id]);
            $this->broadcastRealtime('FASE_UPDATED', ['action' => 'DELETE', 'id_turnamen' => $id]);
            $this->broadcastRealtime('KLASEMEN_UPDATED', ['action' => 'DELETE', 'id_turnamen' => $id]);
        }
        return $ok;
    }

    private function validatePayload(array $data): void {
        $idGame = $data['id_game'] ?? $data['id_cabang'] ?? null;
        if (!is_numeric($idGame) || (int) $idGame <= 0) {
            throw new InvalidArgumentException('ID game wajib diisi dan harus berupa angka positif');
        }
        if (trim((string) ($data['nama_turnamen'] ?? '')) === '') {
            throw new InvalidArgumentException('Nama turnamen tidak boleh kosong');
        }
        foreach (['poin_menang', 'poin_seri', 'poin_kalah'] as $field) {
            if (isset($data[$field]) && (int) $data[$field] < 0) {
                throw new InvalidArgumentException("{$field} tidak boleh bernilai negatif");
            }
        }
        foreach (['bo_liga', 'bo_playoff', 'top_lolos_playoff'] as $field) {
            if (isset($data[$field]) && (int) $data[$field] < 1) {
                throw new InvalidArgumentException("{$field} minimal bernilai 1");
            }
        }
        if (isset($data['ws_port']) && ((int) $data['ws_port'] < 1 || (int) $data['ws_port'] > 65535)) {
            throw new InvalidArgumentException('Port WebSocket harus berada di antara 1 dan 65535');
        }
    }
}
