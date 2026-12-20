<?php
namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\CabangGameService;
use PDOException;

class CabangGameController {
    private CabangGameService $service;

    public function __construct() {
        $this->service = new CabangGameService();
    }

    public function index(): void {
        Response::json(true, 'Data cabang game berhasil dimuat', $this->service->getAll());
    }

    public function show(int $id): void {
        $row = $this->service->getById($id);
        if (!$row) {
            Response::json(false, 'Data cabang game tidak ditemukan', null, 404);
        }
        Response::json(true, 'Detail cabang game berhasil dimuat', $row);
    }

    public function store(): void {
        $data = Request::json();
        if (empty(trim((string) ($data['nama_game'] ?? ''))) || empty(trim((string) ($data['singkatan'] ?? ''))) || empty($data['ukuran_tim_inti'])) {
            Response::json(false, 'Nama game, singkatan, dan ukuran tim inti wajib diisi', null, 400);
        }
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Cabang game berhasil ditambahkan', ['id' => $id, 'id_cabang' => $id], 201);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menambahkan cabang game');
        }
    }

    public function update(int $id): void {
        $existing = $this->service->getById($id);
        if (!$existing) {
            Response::json(false, 'Data cabang game tidak ditemukan', null, 404);
        }
        $data = array_merge($existing, Request::json());
        if (empty(trim((string) ($data['nama_game'] ?? ''))) || empty(trim((string) ($data['singkatan'] ?? ''))) || empty($data['ukuran_tim_inti'])) {
            Response::json(false, 'Nama game, singkatan, dan ukuran tim inti wajib diisi', null, 400);
        }
        try {
            $this->service->update($id, $data);
            Response::json(true, 'Cabang game berhasil diperbarui', ['id' => $id, 'id_cabang' => $id]);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal memperbarui cabang game');
        }
    }

    public function destroy(int $id): void {
        try {
            if (!$this->service->delete($id)) {
                Response::json(false, 'Data cabang game tidak ditemukan', null, 404);
            }
            Response::json(true, 'Cabang game berhasil dihapus');
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menghapus cabang game');
        }
    }
}
