<?php
namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\KlasemenService;
use PDOException;

class KlasemenController {
    private KlasemenService $service;

    public function __construct() {
        $this->service = new KlasemenService();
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
        if (empty($data['id_fase']) || empty($data['id_tim'])) {
            Response::json(false, 'ID fase dan ID tim wajib diisi', null, 400);
        }
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Data klasemen berhasil ditambahkan', ['id' => $id, 'id_klasemen' => $id], 201);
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

        $existing = $this->service->getById($resolvedId);
        if (!$existing) {
            Response::json(false, 'Data klasemen tidak ditemukan', null, 404);
        }

        $merged = array_merge($existing, $data);
        if (empty($merged['id_fase']) || empty($merged['id_tim'])) {
            Response::json(false, 'ID fase dan ID tim wajib diisi', null, 400);
        }
        try {
            $this->service->update($resolvedId, $data);
            Response::json(true, 'Data klasemen berhasil diperbarui', ['id' => $resolvedId, 'id_klasemen' => $resolvedId]);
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
