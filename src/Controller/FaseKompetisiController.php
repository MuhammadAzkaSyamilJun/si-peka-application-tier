<?php
namespace App\Controller;

use App\Contract\CrudServiceInterface;
use App\Core\Request;
use App\Core\Response;
use App\Service\FaseKompetisiService;
use InvalidArgumentException;
use PDOException;

class FaseKompetisiController {
    private CrudServiceInterface $service;

    public function __construct(?CrudServiceInterface $service = null) {
        $this->service = $service ?? new FaseKompetisiService();
    }

    public function index(): void {
        [$limit, $offset] = Request::pagination(100);
        $rawTurnamen = $_GET['id_turnamen'] ?? null;
        $idTurnamen = ($rawTurnamen !== null && $rawTurnamen !== '') ? (int) $rawTurnamen : null;
        $tipeFase = $_GET['tipe_fase'] ?? null;
        $status = $_GET['status'] ?? null;
        Response::json(true, 'Data fase kompetisi berhasil dimuat', $this->service->getAll($limit, $offset, $idTurnamen, $tipeFase, $status));
    }

    public function show(int|string $id): void {
        $resolvedId = Request::resolveId($id);
        if ($resolvedId <= 0) {
            Response::json(false, 'ID fase kompetisi tidak valid', null, 400);
        }
        $row = $this->service->getById($resolvedId);
        if (!$row) {
            Response::json(false, 'Data fase kompetisi tidak ditemukan', null, 404);
        }
        Response::json(true, 'Detail fase kompetisi berhasil dimuat', $row);
    }

    public function store(): void {
        $data = Request::jsonBody();
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Fase kompetisi berhasil ditambahkan', ['id' => $id, 'id_fase' => $id], 201);
        } catch (InvalidArgumentException $e) {
            Response::json(false, $e->getMessage(), null, 400);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menambahkan fase kompetisi');
        }
    }

    public function update(int|string|null $id = null): void {
        $data = Request::jsonBody();
        $resolvedId = Request::resolveId($id, $data, ['id', 'id_fase']);
        if ($resolvedId <= 0) {
            Response::json(false, 'ID fase kompetisi wajib diisi', null, 400);
        }

        if (!$this->service->getById($resolvedId)) {
            Response::json(false, 'Data fase kompetisi tidak ditemukan', null, 404);
        }

        try {
            $this->service->update($resolvedId, $data);
            Response::json(true, 'Fase kompetisi berhasil diperbarui', ['id' => $resolvedId, 'id_fase' => $resolvedId]);
        } catch (InvalidArgumentException $e) {
            Response::json(false, $e->getMessage(), null, 400);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal memperbarui fase kompetisi');
        }
    }

    public function destroy(int|string|null $id = null): void {
        $data = Request::jsonBody();
        $resolvedId = Request::resolveId($id, $data, ['id', 'id_fase']);
        if ($resolvedId <= 0) {
            Response::json(false, 'ID fase kompetisi wajib diisi', null, 400);
        }
        try {
            if (!$this->service->delete($resolvedId)) {
                Response::json(false, 'Data fase kompetisi tidak ditemukan', null, 404);
            }
            Response::json(true, 'Fase kompetisi berhasil dihapus');
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menghapus fase kompetisi');
        }
    }
}
