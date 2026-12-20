<?php
namespace App\Controller;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Service\ValidasiPembayaranService;
use InvalidArgumentException;
use PDOException;
use Throwable;

class ValidasiPembayaranController {
    private ?ValidasiPembayaranService $service = null;

    private function getService(): ValidasiPembayaranService {
        return $this->service ??= new ValidasiPembayaranService();
    }

    public function index(): void {
        try {
            Auth::requireKasAccess();
            $limit = isset($_GET['limit']) ? max(1, min(5000, (int) $_GET['limit'])) : 500;
            $offset = isset($_GET['offset']) ? max(0, (int) $_GET['offset']) : 0;
            Response::json(true, 'Data validasi pembayaran berhasil dimuat', $this->getService()->getAll($limit, $offset));
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memuat data validasi pembayaran');
        }
    }

    public function show(int $id): void {
        try {
            Auth::requireKasAccess();
            $row = $this->getService()->getDetailedById($id);
            if (!$row) {
                Response::json(false, 'Data validasi pembayaran tidak ditemukan', null, 404);
            }
            Response::json(true, 'Detail validasi pembayaran berhasil dimuat', $row);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memuat detail validasi pembayaran');
        }
    }

    public function store(): void {
        try {
            Auth::requireKasAccess();
            $data = Request::json();
            if (
                empty($data['no_pembayaran']) ||
                empty($data['id_tim']) ||
                empty($data['id_metode_pembayaran']) ||
                !isset($data['nominal']) ||
                $data['nominal'] === ''
            ) {
                Response::json(false, 'Nomor pembayaran, ID tim, metode pembayaran, dan nominal wajib diisi', null, 400);
            }
            $id = $this->getService()->create($data);
            Response::json(true, 'Data pembayaran berhasil dicatat', ['id' => $id], 201);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal mencatat data validasi pembayaran');
        }
    }

    public function update(int $id): void {
        try {
            Auth::requireKasAccess();
            $data = Request::json();
            $status = strtoupper(trim((string) ($data['status_validasi'] ?? 'TERVALIDASI')));
            if ($status === '') {
                Response::json(false, 'Status validasi wajib diisi', null, 400);
            }
            $validator = isset($data['id_user_validator']) && $data['id_user_validator'] !== ''
                ? (int) $data['id_user_validator']
                : null;
            $ok = $this->getService()->verifikasi($id, $status, $validator);
            if (!$ok) {
                Response::json(false, 'Data validasi pembayaran tidak ditemukan', null, 404);
            }
            Response::json(true, "Status pembayaran diperbarui menjadi {$status}", [
                'id'              => $id,
                'status_validasi' => $status === 'MENUNGGU' ? 'PENDING' : $status
            ]);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memperbarui status validasi pembayaran');
        }
    }

    public function destroy(int $id): void {
        try {
            Auth::requireKasAccess();
            if (!$this->getService()->getById($id)) {
                Response::json(false, 'Data validasi pembayaran tidak ditemukan', null, 404);
            }
            $this->getService()->delete($id);
            Response::json(true, 'Data validasi pembayaran berhasil dihapus');
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal menghapus data validasi pembayaran');
        }
    }

    private function handleException(Throwable $e, string $context): void {
        if ($e instanceof InvalidArgumentException) {
            Response::json(false, $e->getMessage(), null, 400);
        }
        if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
            Response::json(false, "{$context}: data duplikat atau melanggar relasi database", null, 409);
        }
        Response::json(false, "{$context}: " . $e->getMessage(), null, 500);
    }
}
