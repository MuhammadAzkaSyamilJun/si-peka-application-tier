<?php
namespace App\Service;

use App\Contract\CrudRepositoryInterface;
use App\Contract\CrudServiceInterface;
use App\Contract\RealtimeNotifierInterface;
use App\Dao\FaseKompetisiDao;
use InvalidArgumentException;
use PDOException;

/**
 * Service untuk logika bisnis dan validasi Fase Kompetisi.
 */
class FaseKompetisiService extends BaseService implements CrudServiceInterface {
    private const VALID_TIPE = ['LIGA', 'KNOCKOUT'];
    private const VALID_STATUS = ['BELUM_MULAI', 'BERLANGSUNG', 'SELESAI'];

    private RealtimeNotifierInterface $notifier;

    public function __construct(
        ?CrudRepositoryInterface $dao = null,
        ?RealtimeNotifierInterface $notifier = null
    ) {
        $this->dao = $dao ?? new FaseKompetisiDao();
        $this->notifier = $notifier ?? new WebSocketNotifier();
    }

    public function getAll(
        int $limit = 100,
        int $offset = 0,
        ?int $idTurnamen = null,
        ?string $tipeFase = null,
        ?string $status = null
    ): array {
        return $this->dao->findAllDetailed($limit, $offset, $idTurnamen, $tipeFase, $status);
    }

    public function create(array $data): int {
        $this->validatePayload($data);
        try {
            $id = $this->dao->insert($data);
        } catch (PDOException $e) {
            error_log('[FaseKompetisiService::create] ' . $e->getMessage());
            throw $e;
        }

        $this->notifier->notify('FASE_UPDATED', ['action' => 'CREATE', 'id' => $id]);
        return $id;
    }

    public function update(int $id, array $data): bool {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID fase kompetisi harus lebih besar dari 0');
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
            error_log('[FaseKompetisiService::update] ' . $e->getMessage());
            throw $e;
        }

        if ($ok) {
            $this->notifier->notify('FASE_UPDATED', ['action' => 'UPDATE', 'id' => $id]);
        }
        return $ok;
    }

    public function delete(int $id): bool {
        if ($id <= 0 || !$this->dao->findById($id)) {
            return false;
        }

        try {
            $ok = $this->dao->delete($id);
        } catch (PDOException $e) {
            error_log('[FaseKompetisiService::delete] ' . $e->getMessage());
            throw $e;
        }

        if ($ok) {
            $this->notifier->notify('FASE_UPDATED', ['action' => 'DELETE', 'id' => $id]);
        }
        return $ok;
    }

    private function validatePayload(array $data): void {
        if (!isset($data['id_turnamen']) || !is_numeric($data['id_turnamen']) || (int) $data['id_turnamen'] <= 0) {
            throw new InvalidArgumentException('ID turnamen wajib diisi dan harus berupa angka positif');
        }
        if (trim((string) ($data['nama_fase'] ?? '')) === '') {
            throw new InvalidArgumentException('Nama fase kompetisi tidak boleh kosong');
        }
        $tipe = strtoupper(trim((string) ($data['tipe_fase'] ?? '')));
        if (!in_array($tipe, self::VALID_TIPE, true)) {
            throw new InvalidArgumentException('Tipe fase harus LIGA atau KNOCKOUT');
        }
        $status = strtoupper(trim((string) ($data['status'] ?? 'BELUM_MULAI')));
        if (!in_array($status, self::VALID_STATUS, true)) {
            throw new InvalidArgumentException('Status fase harus BELUM_MULAI, BERLANGSUNG, atau SELESAI');
        }
        if (isset($data['urutan']) && (int) $data['urutan'] < 1) {
            throw new InvalidArgumentException('Urutan fase minimal bernilai 1');
        }
    }
}
