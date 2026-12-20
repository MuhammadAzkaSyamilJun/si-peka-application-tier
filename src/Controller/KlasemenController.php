<?php
namespace App\Controller;

use App\Contract\CrudServiceInterface;
use App\Core\Request;
use App\Core\Response;
use App\Service\KlasemenService;
use InvalidArgumentException;
use PDOException;

class KlasemenController {
    private CrudServiceInterface $service;

    public function __construct(?CrudServiceInterface $service = null) {
        $this->service = $service ?? new KlasemenService();
    }

    public function index(): void {
        [$limit, $offset] = Request::pagination(200);
        $rawFase = $_GET['id_fase'] ?? null;
        $idFase = ($rawFase !== null && $rawFase !== '') ? (int) $rawFase : null;
        $rawTurnamen = $_GET['id_turnamen'] ?? null;
        $idTurnamen = ($rawTurnamen !== null && $rawTurnamen !== '') ? (int) $rawTurnamen : null;
        Response::json(true, 'Data klasemen berhasil dimuat', $this->service->getAll($limit, $offset, $idFase, $idTurnamen));
    }

    public function show(int|string $id): void {
        $resolvedId = Request::resolveId($id);
        if ($resolvedId <= 0) {
            Response::json(false, 'ID klasemen tidak valid', null, 400);
        }
        $row = $this->service->getById($resolvedId);
        if (!$row) {
            Response::json(false, 'Data klasemen tidak ditemukan', null, 404);
        }
        Response::json(true, 'Detail klasemen berhasil dimuat', $row);
    }

    public function store(): void {
        $data = Request::jsonBody();
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Data klasemen berhasil ditambahkan', ['id' => $id, 'id_klasemen' => $id], 201);
        } catch (InvalidArgumentException $e) {
            Response::json(false, $e->getMessage(), null, 400);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menambahkan data klasemen');
        }
    }

    public function update(int|string|null $id = null): void {
        $data = Request::jsonBody();
        $resolvedId = Request::resolveId($id, $data, ['id', 'id_klasemen']);
        if ($resolvedId <= 0) {
            Response::json(false, 'ID klasemen wajib diisi', null, 400);
        }

        if (!$this->service->getById($resolvedId)) {
            Response::json(false, 'Data klasemen tidak ditemukan', null, 404);
        }

        try {
            $this->service->update($resolvedId, $data);
            Response::json(true, 'Data klasemen berhasil diperbarui', ['id' => $resolvedId, 'id_klasemen' => $resolvedId]);
        } catch (InvalidArgumentException $e) {
            Response::json(false, $e->getMessage(), null, 400);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal memperbarui data klasemen');
        }
    }

    public function destroy(int|string|null $id = null): void {
        $data = Request::jsonBody();
        $resolvedId = Request::resolveId($id, $data, ['id', 'id_klasemen']);
        if ($resolvedId <= 0) {
            Response::json(false, 'ID klasemen wajib diisi', null, 400);
        }
        try {
            if (!$this->service->delete($resolvedId)) {
                Response::json(false, 'Data klasemen tidak ditemukan', null, 404);
            }
            Response::json(true, 'Data klasemen berhasil dihapus');
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menghapus data klasemen');
        }
    }
}
