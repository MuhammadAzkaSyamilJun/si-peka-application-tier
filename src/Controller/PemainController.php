<?php
namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\PemainService;
use PDOException;

class PemainController {
    private PemainService $service;

    public function __construct() {
        $this->service = new PemainService();
    }

    public function index(): void {
        [$limit, $offset] = Request::pagination(500);
        $search = $_GET['search'] ?? $_GET['q'] ?? null;
        $search = is_string($search) ? trim($search) : null;
        Response::json(true, 'Data pemain berhasil dimuat', $this->service->getAll($limit, $offset, $search ?: null));
    }

    public function show(int $id): void {
        $row = $this->service->getById($id);
        if (!$row) {
            Response::json(false, 'Data pemain tidak ditemukan', null, 404);
        }
        Response::json(true, 'Detail pemain berhasil dimuat', $row);
    }

    public function store(): void {
        $data = Request::json();
        if (empty($data['id_tim']) || empty(trim((string) ($data['nickname'] ?? ''))) || empty(trim((string) ($data['nama_lengkap'] ?? ''))) || empty(trim((string) ($data['role_ingame'] ?? '')))) {
            Response::json(false, 'ID tim, nickname, nama lengkap, dan role in-game wajib diisi', null, 400);
        }
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Pemain berhasil ditambahkan', ['id' => $id, 'id_pemain' => $id], 201);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menambahkan pemain');
        }
    }

    public function update(int $id): void {
        $existing = $this->service->getById($id);
        if (!$existing) {
            Response::json(false, 'Data pemain tidak ditemukan', null, 404);
        }
        $input = Request::json();
        $data = array_merge($existing, $input);
        if (isset($input['status_pemain']) && !isset($input['is_inti'])) {
            unset($data['is_inti']);
        } elseif (isset($input['is_inti']) && !isset($input['status_pemain'])) {
            unset($data['status_pemain']);
        }
        if (empty($data['id_tim']) || empty(trim((string) ($data['nickname'] ?? ''))) || empty(trim((string) ($data['nama_lengkap'] ?? ''))) || empty(trim((string) ($data['role_ingame'] ?? '')))) {
            Response::json(false, 'ID tim, nickname, nama lengkap, dan role in-game wajib diisi', null, 400);
        }
        try {
            $this->service->update($id, $data);
            Response::json(true, 'Pemain berhasil diperbarui', ['id' => $id, 'id_pemain' => $id]);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal memperbarui pemain');
        }
    }

    public function destroy(int $id): void {
        try {
            if (!$this->service->delete($id)) {
                Response::json(false, 'Data pemain tidak ditemukan', null, 404);
            }
            Response::json(true, 'Pemain berhasil dihapus');
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menghapus pemain');
        }
    }
}
