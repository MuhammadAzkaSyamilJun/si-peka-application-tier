<?php
namespace App\Controller;

use App\Contract\CrudServiceInterface;
use App\Core\Request;
use App\Core\Response;
use App\Service\PengaturanTurnamenService;
use InvalidArgumentException;
use PDOException;

class PengaturanTurnamenController {
    private CrudServiceInterface $service;

    public function __construct(?CrudServiceInterface $service = null) {
        $this->service = $service ?? new PengaturanTurnamenService();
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
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Pengaturan turnamen berhasil ditambahkan', ['id' => $id, 'id_pengaturan' => $id], 201);
        } catch (InvalidArgumentException $e) {
            Response::json(false, $e->getMessage(), null, 400);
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

        if (!$this->service->getById($resolvedId)) {
            Response::json(false, 'Data pengaturan turnamen tidak ditemukan', null, 404);
        }

        try {
            $this->service->update($resolvedId, $data);
            Response::json(true, 'Pengaturan turnamen berhasil diperbarui', ['id' => $resolvedId, 'id_pengaturan' => $resolvedId]);
        } catch (InvalidArgumentException $e) {
            Response::json(false, $e->getMessage(), null, 400);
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
}
