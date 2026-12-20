<?php
namespace App\Controller;

use App\Contract\CrudServiceInterface;
use App\Core\Request;
use App\Core\Response;
use App\Service\PertandinganService;
use InvalidArgumentException;
use PDOException;

class PertandinganController {
    private CrudServiceInterface $service;

    public function __construct(?CrudServiceInterface $service = null) {
        $this->service = $service ?? new PertandinganService();
    }

    public function index(): void {
        [$limit, $offset] = Request::pagination(50);
        $rawFase = $_GET['id_fase'] ?? null;
        $idFase = ($rawFase !== null && $rawFase !== '') ? (int) $rawFase : null;
        $rawTurnamen = $_GET['id_turnamen'] ?? null;
        $idTurnamen = ($rawTurnamen !== null && $rawTurnamen !== '') ? (int) $rawTurnamen : null;
        $status = $_GET['status_match'] ?? $_GET['status'] ?? null;
        $keyword = $_GET['q'] ?? null;

        Response::json(
            true,
            'Data pertandingan berhasil dimuat',
            $this->service->getAll($limit, $offset, $idFase, $idTurnamen, $status, $keyword)
        );
    }

    public function show(int|string $id): void {
        $resolvedId = Request::resolveId($id);
        if ($resolvedId <= 0) {
            Response::json(false, 'ID pertandingan tidak valid', null, 400);
        }
        $row = $this->service->getById($resolvedId);
        if (!$row) {
            Response::json(false, 'Data pertandingan tidak ditemukan', null, 404);
        }
        Response::json(true, 'Detail pertandingan berhasil dimuat', $row);
    }

    public function store(): void {
        $data = Request::jsonBody();
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Pertandingan berhasil ditambahkan', ['id' => $id, 'id_pertandingan' => $id], 201);
        } catch (InvalidArgumentException $e) {
            Response::json(false, $e->getMessage(), null, 400);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menambahkan pertandingan');
        }
    }

    public function update(int|string|null $id = null): void {
        $data = Request::jsonBody();
        $resolvedId = Request::resolveId($id, $data, ['id', 'id_pertandingan']);
        if ($resolvedId <= 0) {
            Response::json(false, 'ID pertandingan wajib diisi', null, 400);
        }

        if (!$this->service->getById($resolvedId)) {
            Response::json(false, 'Data pertandingan tidak ditemukan', null, 404);
        }

        try {
            $this->service->update($resolvedId, $data);
            Response::json(true, 'Pertandingan berhasil diperbarui', ['id' => $resolvedId, 'id_pertandingan' => $resolvedId]);
        } catch (InvalidArgumentException $e) {
            Response::json(false, $e->getMessage(), null, 400);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal memperbarui pertandingan');
        }
    }

    public function destroy(int|string|null $id = null): void {
        $data = Request::jsonBody();
        $resolvedId = Request::resolveId($id, $data, ['id', 'id_pertandingan']);
        if ($resolvedId <= 0) {
            Response::json(false, 'ID pertandingan wajib diisi', null, 400);
        }
        try {
            if (!$this->service->delete($resolvedId)) {
                Response::json(false, 'Data pertandingan tidak ditemukan', null, 404);
            }
            Response::json(true, 'Pertandingan berhasil dihapus');
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menghapus pertandingan');
        }
    }
}
