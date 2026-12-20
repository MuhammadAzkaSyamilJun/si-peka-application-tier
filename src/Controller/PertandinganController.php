<?php
namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\PertandinganService;
use PDOException;

class PertandinganController {
    private PertandinganService $service;
    private const VALID_STATUS = ['TERJADWAL', 'LIVE', 'SELESAI'];

    public function __construct() {
        $this->service = new PertandinganService();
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
        $this->validatePayload($data);
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Pertandingan berhasil ditambahkan', ['id' => $id, 'id_pertandingan' => $id], 201);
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

        $existing = $this->service->getById($resolvedId);
        if (!$existing) {
            Response::json(false, 'Data pertandingan tidak ditemukan', null, 404);
        }

        $this->validatePayload(array_merge($existing, $data));
        try {
            $this->service->update($resolvedId, $data);
            Response::json(true, 'Pertandingan berhasil diperbarui', ['id' => $resolvedId, 'id_pertandingan' => $resolvedId]);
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

    private function validatePayload(array $data): void {
        if (
            empty($data['id_fase']) ||
            empty(trim((string) ($data['kode_match'] ?? ''))) ||
            empty(trim((string) ($data['babak'] ?? ''))) ||
            empty($data['tanggal']) ||
            empty($data['waktu']) ||
            empty($data['id_tim_a']) ||
            empty($data['id_tim_b'])
        ) {
            Response::json(false, 'ID fase, kode match, babak, tanggal, waktu, dan kedua tim wajib diisi', null, 400);
        }
        if ((int) $data['id_tim_a'] === (int) $data['id_tim_b']) {
            Response::json(false, 'Tim A dan Tim B tidak boleh sama', null, 400);
        }
        $status = strtoupper((string) ($data['status_match'] ?? 'TERJADWAL'));
        if (!in_array($status, self::VALID_STATUS, true)) {
            Response::json(false, 'Status match harus TERJADWAL, LIVE, atau SELESAI', null, 400);
        }
    }
}
