<?php
namespace App\Controller;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Service\KategoriKasService;
use PDOException;
use Throwable;

class KategoriKasController {
    private ?KategoriKasService $service = null;

    private function getService(): KategoriKasService {
        return $this->service ??= new KategoriKasService();
    }

    public function index(): void {
        try {
            Auth::requireKasAccess();
            Response::json(true, 'Data kategori kas berhasil dimuat', $this->getService()->getAll());
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memuat data kategori kas');
        }
    }

    public function show(int $id): void {
        try {
            Auth::requireKasAccess();
            $row = $this->getService()->getById($id);
            if (!$row) {
                Response::json(false, 'Kategori kas tidak ditemukan', null, 404);
            }
            Response::json(true, 'Detail kategori kas berhasil dimuat', $row);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memuat detail kategori kas');
        }
    }

    public function store(): void {
        try {
            Auth::requireKasAccess();
            $data = Request::json();
            $jenis = strtoupper(trim((string) ($data['jenis'] ?? '')));
            if (empty($data['nama_kategori']) || !in_array($jenis, ['MASUK', 'KELUAR'], true)) {
                Response::json(false, 'Nama kategori dan jenis (MASUK/KELUAR) wajib diisi', null, 400);
            }
            $data['jenis'] = $jenis;
            $id = $this->getService()->create($data);
            Response::json(true, 'Kategori kas berhasil ditambahkan', ['id' => $id], 201);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal menambahkan kategori kas');
        }
    }

    public function update(int $id): void {
        try {
            Auth::requireKasAccess();
            $existing = $this->getService()->getById($id);
            if (!$existing) {
                Response::json(false, 'Kategori kas tidak ditemukan', null, 404);
            }
            $data = array_merge($existing, Request::json());
            $jenis = strtoupper(trim((string) ($data['jenis'] ?? '')));
            if (empty($data['nama_kategori']) || !in_array($jenis, ['MASUK', 'KELUAR'], true)) {
                Response::json(false, 'Nama kategori dan jenis (MASUK/KELUAR) wajib diisi', null, 400);
            }
            $data['jenis'] = $jenis;
            $this->getService()->update($id, $data);
            Response::json(true, 'Kategori kas berhasil diperbarui', ['id' => $id]);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memperbarui kategori kas');
        }
    }

    public function destroy(int $id): void {
        try {
            Auth::requireKasAccess();
            if (!$this->getService()->getById($id)) {
                Response::json(false, 'Kategori kas tidak ditemukan', null, 404);
            }
            $this->getService()->delete($id);
            Response::json(true, 'Kategori kas berhasil dihapus');
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal menghapus kategori kas');
        }
    }

    private function handleException(Throwable $e, string $context): void {
        if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
            Response::json(false, "{$context}: data masih digunakan atau melanggar relasi database", null, 409);
        }
        Response::json(false, "{$context}: " . $e->getMessage(), null, 500);
    }
}
