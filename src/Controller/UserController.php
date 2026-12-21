<?php
namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\UserService;
use PDOException;

class UserController {
    private UserService $service;

    public function __construct() {
        $this->service = new UserService();
    }

    public function index(): void {
        $q = $_GET['q'] ?? null;
        Response::json(true, 'Data user berhasil dimuat', $this->service->getAll($q));
    }

    public function show(int $id): void {
        $row = $this->service->getById($id);
        if (!$row) {
            Response::json(false, 'Data user tidak ditemukan', null, 404);
        }
        Response::json(true, 'Detail user berhasil dimuat', $row);
    }

    public function store(): void {
        $data = Request::json();
        $nama = trim((string) ($data['nama_lengkap'] ?? $data['nama'] ?? ''));
        if (empty($data['id_role']) || empty(trim((string) ($data['username'] ?? ''))) || $nama === '' || empty($data['password'])) {
            Response::json(false, 'Role, username, nama lengkap, dan password wajib diisi', null, 400);
        }
        try {
            $id = $this->service->create($data);
            Response::json(true, 'User berhasil ditambahkan', ['id' => $id, 'id_user' => $id], 201);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menambahkan user');
        }
    }

    public function update(int $id): void {
        $existing = $this->service->getById($id);
        if (!$existing) {
            Response::json(false, 'Data user tidak ditemukan', null, 404);
        }
        $input = Request::json();
        $data = array_merge($existing, $input);
        if (!isset($input['password']) || trim((string) $input['password']) === '') {
            unset($data['password']);
        }
        $nama = trim((string) ($input['nama_lengkap'] ?? $input['nama'] ?? $existing['nama'] ?? ''));
        $data['nama'] = $nama;
        $data['nama_lengkap'] = $nama;
        if (empty($data['id_role']) || empty(trim((string) ($data['username'] ?? ''))) || $nama === '') {
            Response::json(false, 'Role, username, dan nama lengkap wajib diisi', null, 400);
        }
        try {
            $this->service->update($id, $data);
            Response::json(true, 'User berhasil diperbarui', ['id' => $id, 'id_user' => $id]);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal memperbarui user');
        }
    }

    public function destroy(int $id): void {
        try {
            if (!$this->service->delete($id)) {
                Response::json(false, 'Data user tidak ditemukan', null, 404);
            }
            Response::json(true, 'User berhasil dihapus');
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menghapus user');
        }
    }
}
