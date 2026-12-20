<?php
namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\RoleService;
use PDOException;

class RoleController {
    private RoleService $service;

    public function __construct() {
        $this->service = new RoleService();
    }

    public function index(): void {
        Response::json(true, 'Data role berhasil dimuat', $this->service->getAll());
    }

    public function show(int $id): void {
        $row = $this->service->getById($id);
        if (!$row) {
            Response::json(false, 'Data role tidak ditemukan', null, 404);
        }
        Response::json(true, 'Detail role berhasil dimuat', $row);
    }

    public function store(): void {
        $data = Request::json();
        if (empty(trim((string) ($data['nama_role'] ?? '')))) {
            Response::json(false, 'Nama role wajib diisi', null, 400);
        }
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Role berhasil ditambahkan', ['id' => $id, 'id_role' => $id], 201);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menambahkan role');
        }
    }

    public function update(int $id): void {
        $existing = $this->service->getById($id);
        if (!$existing) {
            Response::json(false, 'Data role tidak ditemukan', null, 404);
        }
        $data = array_merge($existing, Request::json());
        if (empty(trim((string) ($data['nama_role'] ?? '')))) {
            Response::json(false, 'Nama role wajib diisi', null, 400);
        }
        try {
            $this->service->update($id, $data);
            Response::json(true, 'Role berhasil diperbarui', ['id' => $id, 'id_role' => $id]);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal memperbarui role');
        }
    }

    public function destroy(int $id): void {
        try {
            if (!$this->service->delete($id)) {
                Response::json(false, 'Data role tidak ditemukan', null, 404);
            }
            Response::json(true, 'Role berhasil dihapus');
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menghapus role');
        }
    }
}
