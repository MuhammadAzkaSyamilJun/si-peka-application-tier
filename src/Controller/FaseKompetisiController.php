<?php
namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\FaseKompetisiService;
use PDOException;

class FaseKompetisiController {
    private FaseKompetisiService $service;
    private const VALID_TIPE = ['LIGA', 'KNOCKOUT'];
    private const VALID_STATUS = ['BELUM_MULAI', 'BERLANGSUNG', 'SELESAI'];

    public function __construct() {
        $this->service = new FaseKompetisiService();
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
        $this->validatePayload($data);
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Fase kompetisi berhasil ditambahkan', ['id' => $id, 'id_fase' => $id], 201);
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

        $existing = $this->service->getById($resolvedId);
        if (!$existing) {
            Response::json(false, 'Data fase kompetisi tidak ditemukan', null, 404);
        }

        $this->validatePayload(array_merge($existing, $data));
        try {
            $this->service->update($resolvedId, $data);
            Response::json(true, 'Fase kompetisi berhasil diperbarui', ['id' => $resolvedId, 'id_fase' => $resolvedId]);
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

    private function validatePayload(array $data): void {
        if (empty($data['id_turnamen']) || empty(trim((string) ($data['nama_fase'] ?? ''))) || empty($data['tipe_fase'])) {
            Response::json(false, 'ID turnamen, nama fase, dan tipe fase wajib diisi', null, 400);
        }
        $tipe = strtoupper((string) $data['tipe_fase']);
        if (!in_array($tipe, self::VALID_TIPE, true)) {
            Response::json(false, 'Tipe fase harus LIGA atau KNOCKOUT', null, 400);
        }
        $status = strtoupper((string) ($data['status'] ?? 'BELUM_MULAI'));
        if (!in_array($status, self::VALID_STATUS, true)) {
            Response::json(false, 'Status fase harus BELUM_MULAI, BERLANGSUNG, atau SELESAI', null, 400);
        }
    }
}
