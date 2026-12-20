<?php
namespace App\Controller;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Service\MetodePembayaranService;
use PDOException;
use Throwable;

class MetodePembayaranController {
    private ?MetodePembayaranService $service = null;

    private function getService(): MetodePembayaranService {
        return $this->service ??= new MetodePembayaranService();
    }

    public function index(): void {
        try {
            Auth::requireKasAccess();
            Response::json(true, 'Data metode pembayaran berhasil dimuat', $this->getService()->getAll());
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memuat data metode pembayaran');
        }
    }

    public function show(int $id): void {
        try {
            Auth::requireKasAccess();
            $row = $this->getService()->getById($id);
            if (!$row) {
                Response::json(false, 'Metode pembayaran tidak ditemukan', null, 404);
            }
            Response::json(true, 'Detail metode pembayaran berhasil dimuat', $row);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memuat detail metode pembayaran');
        }
    }

    public function store(): void {
        try {
            Auth::requireKasAccess();
            $data = Request::json();
            if (empty($data['keterangan'])) {
                Response::json(false, 'Keterangan metode pembayaran wajib diisi', null, 400);
            }
            $id = $this->getService()->create($data);
            Response::json(true, 'Metode pembayaran berhasil ditambahkan', ['id' => $id], 201);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal menambahkan metode pembayaran');
        }
    }

    public function update(int $id): void {
        try {
            Auth::requireKasAccess();
            $existing = $this->getService()->getById($id);
            if (!$existing) {
                Response::json(false, 'Metode pembayaran tidak ditemukan', null, 404);
            }
            $data = array_merge($existing, Request::json());
            if (empty($data['keterangan'])) {
                Response::json(false, 'Keterangan metode pembayaran wajib diisi', null, 400);
            }
            $this->getService()->update($id, $data);
            Response::json(true, 'Metode pembayaran berhasil diperbarui', ['id' => $id]);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memperbarui metode pembayaran');
        }
    }

    public function destroy(int $id): void {
        try {
            Auth::requireKasAccess();
            if (!$this->getService()->getById($id)) {
                Response::json(false, 'Metode pembayaran tidak ditemukan', null, 404);
            }
            $this->getService()->delete($id);
            Response::json(true, 'Metode pembayaran berhasil dihapus');
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal menghapus metode pembayaran');
        }
    }

    private function handleException(Throwable $e, string $context): void {
        if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
            Response::json(false, "{$context}: data masih digunakan atau melanggar relasi database", null, 409);
        }
        Response::json(false, "{$context}: " . $e->getMessage(), null, 500);
    }
}
