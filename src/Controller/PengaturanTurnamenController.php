<?php
namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\PengaturanTurnamenService;
use PDOException;

class PengaturanTurnamenController {
    private PengaturanTurnamenService $service;

    public function __construct() {
        $this->service = new PengaturanTurnamenService();
    }

    public function index(): void {
        [$limit, $offset] = Request::pagination(100);
        $rawGame = $_GET['id_game'] ?? $_GET['id_cabang'] ?? null;
        $idGame = ($rawGame !== null && $rawGame !== '') ? (int) $rawGame : null;
        Response::json(true, 'Data pengaturan turnamen berhasil dimuat', $this->service->getAll($limit, $offset, $idGame));
    }

    public function show(int|string $id): void {
        $resolvedId = Request::resolveId($id);
        if ($resolvedId <= 0) {
            Response::json(false, 'ID pengaturan turnamen tidak valid', null, 400);
        }
        $row = $this->service->getById($resolvedId);
        if (!$row) {
            Response::json(false, 'Data pengaturan turnamen tidak ditemukan', null, 404);
        }
        Response::json(true, 'Detail pengaturan turnamen berhasil dimuat', $row);
    }

    public function store(): void {
        $data = Request::jsonBody();
        $this->validatePayload($data);
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Pengaturan turnamen berhasil ditambahkan', ['id' => $id, 'id_pengaturan' => $id], 201);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menambahkan pengaturan turnamen');
        }
    }

    public function update(int|string|null $id = null): void {
        $data = Request::jsonBody();
        $resolvedId = Request::resolveId($id, $data, ['id', 'id_pengaturan']);
        if ($resolvedId <= 0 && $id === null) {
            $resolvedId = $this->service->getFirstId() ?? 0;
        }
        if ($resolvedId <= 0) {
            Response::json(false, 'Data pengaturan turnamen tidak ditemukan', null, 404);
        }

        $existing = $this->service->getById($resolvedId);
        if (!$existing) {
            Response::json(false, 'Data pengaturan turnamen tidak ditemukan', null, 404);
        }

        $this->validatePayload(array_merge($existing, $data));
        try {
            $this->service->update($resolvedId, $data);
            Response::json(true, 'Pengaturan turnamen berhasil diperbarui', ['id' => $resolvedId, 'id_pengaturan' => $resolvedId]);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal memperbarui pengaturan turnamen');
        }
    }

    public function destroy(int|string|null $id = null): void {
        $data = Request::jsonBody();
        $resolvedId = Request::resolveId($id, $data, ['id', 'id_pengaturan']);
        if ($resolvedId <= 0) {
            Response::json(false, 'ID pengaturan turnamen wajib diisi', null, 400);
        }
        try {
            if (!$this->service->getById($resolvedId)) {
                Response::json(false, 'Data pengaturan turnamen tidak ditemukan', null, 404);
            }
            if ($this->service->hasPertandingan($resolvedId)) {
                Response::json(false, 'Gagal menghapus pengaturan turnamen: turnamen masih memiliki data pertandingan', null, 409);
            }
            $this->service->delete($resolvedId);
            Response::json(true, 'Pengaturan turnamen berhasil dihapus');
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menghapus pengaturan turnamen');
        }
    }

    private function validatePayload(array $data): void {
        $idGame = $data['id_game'] ?? $data['id_cabang'] ?? null;
        if (!is_numeric($idGame) || (int) $idGame <= 0 || trim((string) ($data['nama_turnamen'] ?? '')) === '') {
            Response::json(false, 'ID game dan nama turnamen wajib diisi', null, 400);
        }
    }
}
