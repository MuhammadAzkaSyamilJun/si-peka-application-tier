<?php
namespace App\Controller;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Service\KasTransaksiService;
use PDOException;
use Throwable;

class KasTransaksiController {
    private ?KasTransaksiService $service = null;

    private function getService(): KasTransaksiService {
        return $this->service ??= new KasTransaksiService();
    }

    public function index(): void {
        try {
            Auth::requireKasAccess();
            $limit = isset($_GET['limit']) ? max(1, min(5000, (int) $_GET['limit'])) : 500;
            if (isset($_GET['offset'])) {
                $offset = max(0, (int) $_GET['offset']);
            } elseif (isset($_GET['page'])) {
                $offset = (max(1, (int) $_GET['page']) - 1) * $limit;
            } else {
                $offset = 0;
            }
            Response::json(true, 'Data transaksi kas berhasil dimuat', $this->getService()->getAll($limit, $offset));
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memuat data transaksi kas');
        }
    }

    public function show(int $id): void {
        try {
            Auth::requireKasAccess();
            $row = $this->getService()->getDetailedById($id);
            if (!$row) {
                Response::json(false, 'Transaksi kas tidak ditemukan', null, 404);
            }
            Response::json(true, 'Detail transaksi kas berhasil dimuat', $row);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memuat detail transaksi kas');
        }
    }

    public function store(): void {
        try {
            Auth::requireKasAccess();
            $data = Request::json();
            if (empty($data['id_user'])) {
                $claims = Auth::decodeBearerToken();
                if (!empty($claims['id_user'])) {
                    $data['id_user'] = (int) $claims['id_user'];
                }
            }
            if (
                empty($data['no_transaksi']) ||
                empty($data['tanggal']) ||
                empty($data['id_kategori_kas']) ||
                empty($data['id_metode_pembayaran']) ||
                empty($data['id_user'])
            ) {
                Response::json(false, 'Nomor transaksi, tanggal, kategori kas, metode pembayaran, dan user pencatat wajib diisi', null, 400);
            }
            $id = $this->getService()->create($data);
            Response::json(true, 'Transaksi kas berhasil dicatat', ['id' => $id], 201);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal mencatat transaksi kas');
        }
    }

    public function update(int $id): void {
        try {
            Auth::requireKasAccess();
            $existing = $this->getService()->getById($id);
            if (!$existing) {
                Response::json(false, 'Transaksi kas tidak ditemukan', null, 404);
            }
            $data = array_merge($existing, Request::json());
            if (empty($data['tanggal']) || empty($data['id_kategori_kas']) || empty($data['id_metode_pembayaran'])) {
                Response::json(false, 'Tanggal, kategori kas, dan metode pembayaran wajib diisi', null, 400);
            }
            $this->getService()->update($id, $data);
            Response::json(true, 'Transaksi kas berhasil diperbarui', ['id' => $id]);
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal memperbarui transaksi kas');
        }
    }

    public function destroy(int $id): void {
        try {
            Auth::requireKasAccess();
            if (!$this->getService()->getById($id)) {
                Response::json(false, 'Transaksi kas tidak ditemukan', null, 404);
            }
            $this->getService()->delete($id);
            Response::json(true, 'Transaksi kas berhasil dihapus');
        } catch (Throwable $e) {
            $this->handleException($e, 'Gagal menghapus transaksi kas');
        }
    }

    private function handleException(Throwable $e, string $context): void {
        if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
            Response::json(false, "{$context}: data duplikat atau melanggar relasi database", null, 409);
        }
        Response::json(false, "{$context}: " . $e->getMessage(), null, 500);
    }
}
