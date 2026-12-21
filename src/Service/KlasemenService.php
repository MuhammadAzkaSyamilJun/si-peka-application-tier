<?php
namespace App\Service;

use App\Contract\CrudRepositoryInterface;
use App\Contract\CrudServiceInterface;
use App\Contract\RealtimeNotifierInterface;
use App\Dao\KlasemenDao;
use InvalidArgumentException;
use PDOException;

/**
 * Service untuk logika bisnis dan kalkulasi poin Klasemen.
 */
class KlasemenService extends BaseService implements CrudServiceInterface {
    private RealtimeNotifierInterface $notifier;

    public function __construct(
        ?CrudRepositoryInterface $dao = null,
        ?RealtimeNotifierInterface $notifier = null
    ) {
        $this->dao = $dao ?? new KlasemenDao();
        $this->notifier = $notifier ?? new WebSocketNotifier();
    }

    public function getAll(
        int $limit = 100,
        int $offset = 0,
        ?int $idFase = null,
        ?int $idTurnamen = null
    ): array {
        return $this->dao->findAllDetailed($limit, $offset, $idFase, $idTurnamen);
    }

    public function create(array $data): int {
        $this->validatePayload($data);
        $data = $this->computePoinIfMissing($data);

        try {
            $id = $this->dao->insert($data);
        } catch (PDOException $e) {
            error_log('[KlasemenService::create] ' . $e->getMessage());
            throw $e;
        }

        $this->notifier->notify('KLASEMEN_UPDATED', ['action' => 'CREATE', 'id' => $id]);
        return $id;
    }

    public function update(int $id, array $data): bool {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID klasemen harus lebih besar dari 0');
        }
        $existing = $this->dao->findById($id);
        if (!$existing) {
            return false;
        }

        $merged = array_merge($existing, $data);
        if (!array_key_exists('poin', $data) && array_key_exists('menang', $data)) {
            unset($merged['poin']);
        }
        $this->validatePayload($merged);
        $merged = $this->computePoinIfMissing($merged);

        try {
            $ok = $this->dao->update($id, $merged);
        } catch (PDOException $e) {
            error_log('[KlasemenService::update] ' . $e->getMessage());
            throw $e;
        }

        if ($ok) {
            $this->notifier->notify('KLASEMEN_UPDATED', ['action' => 'UPDATE', 'id' => $id]);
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
            error_log('[KlasemenService::delete] ' . $e->getMessage());
            throw $e;
        }

        if ($ok) {
            $this->notifier->notify('KLASEMEN_UPDATED', ['action' => 'DELETE', 'id' => $id]);
        }
        return $ok;
    }

    private function validatePayload(array $data): void {
        if (!isset($data['id_fase']) || !is_numeric($data['id_fase']) || (int) $data['id_fase'] <= 0) {
            throw new InvalidArgumentException('ID fase wajib diisi dan harus berupa angka positif');
        }
        if (!isset($data['id_tim']) || !is_numeric($data['id_tim']) || (int) $data['id_tim'] <= 0) {
            throw new InvalidArgumentException('ID tim wajib diisi dan harus berupa angka positif');
        }
        foreach (['main', 'menang', 'kalah', 'game_win', 'game_lose', 'poin'] as $field) {
            if (isset($data[$field]) && $data[$field] !== '' && (int) $data[$field] < 0) {
                throw new InvalidArgumentException("Nilai {$field} tidak boleh negatif");
            }
        }
    }

    private function computePoinIfMissing(array $data): array {
        if (!isset($data['poin']) || $data['poin'] === '') {
            $poinMenang = $this->dao->findPoinMenangByFase((int) $data['id_fase']);
            $data['poin'] = (int) ($data['menang'] ?? 0) * $poinMenang;
        }
        return $data;
    }
}
