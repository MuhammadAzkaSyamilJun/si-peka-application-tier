<?php
namespace App\Service;

use App\Contract\CrudRepositoryInterface;
use App\Contract\CrudServiceInterface;
use App\Contract\RealtimeNotifierInterface;
use App\Dao\PertandinganDao;
use InvalidArgumentException;
use PDOException;

/**
 * Service untuk logika bisnis pertandingan, penentuan pemenang, dan live score broadcast.
 */
class PertandinganService extends BaseService implements CrudServiceInterface {
    private const VALID_STATUS = ['TERJADWAL', 'LIVE', 'SELESAI'];

    private RealtimeNotifierInterface $notifier;

    public function __construct(
        ?CrudRepositoryInterface $dao = null,
        ?RealtimeNotifierInterface $notifier = null
    ) {
        $this->dao = $dao ?? new PertandinganDao();
        $this->notifier = $notifier ?? new WebSocketNotifier();
    }

    public function getAll(
        int $limit = 50,
        int $offset = 0,
        ?int $idFase = null,
        ?int $idTurnamen = null,
        ?string $status = null,
        ?string $keyword = null
    ): array {
        return $this->dao->findAllDetailed($limit, $offset, $idFase, $idTurnamen, $status, $keyword);
    }

    public function create(array $data): int {
        $this->validatePayload($data);
        $data = $this->resolvePemenang($data);

        try {
            $id = $this->dao->insert($data);
        } catch (PDOException $e) {
            error_log('[PertandinganService::create] ' . $e->getMessage());
            throw $e;
        }

        $this->notifier->notify('PERTANDINGAN_UPDATED', [
            'action'       => 'CREATE',
            'id'           => $id,
            'status_match' => strtoupper($data['status_match'] ?? 'TERJADWAL'),
        ]);
        return $id;
    }

    public function update(int $id, array $data): bool {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID pertandingan harus lebih besar dari 0');
        }
        $existing = $this->dao->findById($id);
        if (!$existing) {
            return false;
        }

        $merged = array_merge($existing, $data);
        if (!array_key_exists('id_pemenang', $data)) {
            unset($merged['id_pemenang']);
        }
        $this->validatePayload($merged);
        $merged = $this->resolvePemenang($merged);

        try {
            $ok = $this->dao->update($id, $merged);
        } catch (PDOException $e) {
            error_log('[PertandinganService::update] ' . $e->getMessage());
            throw $e;
        }

        if ($ok) {
            $this->notifier->notify('PERTANDINGAN_UPDATED', [
                'action'       => 'UPDATE',
                'id'           => $id,
                'skor_a'       => (int) ($merged['skor_a'] ?? 0),
                'skor_b'       => (int) ($merged['skor_b'] ?? 0),
                'status_match' => strtoupper($merged['status_match'] ?? 'TERJADWAL'),
                'id_pemenang'  => $merged['id_pemenang'],
            ]);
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
            error_log('[PertandinganService::delete] ' . $e->getMessage());
            throw $e;
        }

        if ($ok) {
            $this->notifier->notify('PERTANDINGAN_UPDATED', ['action' => 'DELETE', 'id' => $id]);
        }
        return $ok;
    }

    private function validatePayload(array $data): void {
        if (!isset($data['id_fase']) || !is_numeric($data['id_fase']) || (int) $data['id_fase'] <= 0) {
            throw new InvalidArgumentException('ID fase wajib diisi dan harus berupa angka positif');
        }
        if (trim((string) ($data['kode_match'] ?? '')) === '' || trim((string) ($data['babak'] ?? '')) === '') {
            throw new InvalidArgumentException('Kode match dan babak pertandingan tidak boleh kosong');
        }
        if (trim((string) ($data['tanggal'] ?? '')) === '' || trim((string) ($data['waktu'] ?? '')) === '') {
            throw new InvalidArgumentException('Tanggal dan waktu pertandingan wajib diisi');
        }
        if (
            !isset($data['id_tim_a']) || !is_numeric($data['id_tim_a']) || (int) $data['id_tim_a'] <= 0 ||
            !isset($data['id_tim_b']) || !is_numeric($data['id_tim_b']) || (int) $data['id_tim_b'] <= 0
        ) {
            throw new InvalidArgumentException('ID tim A dan ID tim B wajib diisi dan valid');
        }
        if ((int) $data['id_tim_a'] === (int) $data['id_tim_b']) {
            throw new InvalidArgumentException('Tim A dan Tim B tidak boleh sama');
        }
        if ((isset($data['skor_a']) && (int) $data['skor_a'] < 0) || (isset($data['skor_b']) && (int) $data['skor_b'] < 0)) {
            throw new InvalidArgumentException('Skor pertandingan tidak boleh negatif');
        }
        if (isset($data['best_of']) && (int) $data['best_of'] < 1) {
            throw new InvalidArgumentException('Best of minimal bernilai 1');
        }
        $status = strtoupper(trim((string) ($data['status_match'] ?? 'TERJADWAL')));
        if (!in_array($status, self::VALID_STATUS, true)) {
            throw new InvalidArgumentException('Status match harus TERJADWAL, LIVE, atau SELESAI');
        }
    }

    private function resolvePemenang(array $data): array {
        $status = strtoupper($data['status_match'] ?? 'TERJADWAL');
        if ($status !== 'SELESAI') {
            $data['id_pemenang'] = null;
            return $data;
        }
        if (empty($data['id_pemenang'])) {
            $skorA = (int) ($data['skor_a'] ?? 0);
            $skorB = (int) ($data['skor_b'] ?? 0);
            if ($skorA > $skorB) {
                $data['id_pemenang'] = (int) $data['id_tim_a'];
            } elseif ($skorB > $skorA) {
                $data['id_pemenang'] = (int) $data['id_tim_b'];
            } else {
                $data['id_pemenang'] = null;
            }
        }
        return $data;
    }
}
