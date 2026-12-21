<?php
namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\TimService;
use PDOException;

class TimController {
    private TimService $service;

    public function __construct() {
        $this->service = new TimService();
    }

    public function index(): void {
        [$limit, $offset] = Request::pagination(500);
        $search = $_GET['search'] ?? $_GET['q'] ?? null;
        $search = is_string($search) ? trim($search) : null;
        Response::json(true, 'Data tim berhasil dimuat', $this->service->getAll($limit, $offset, $search ?: null));
    }

    public function show(int $id): void {
        $row = $this->service->getById($id);
        if (!$row) {
            Response::json(false, 'Data tim tidak ditemukan', null, 404);
        }
        Response::json(true, 'Detail tim berhasil dimuat', $row);
    }

    public function store(): void {
        $data = Request::json();
        $idGame = $data['id_cabang'] ?? $data['id_game'] ?? null;
        $tag = trim((string) ($data['tag'] ?? $data['singkatan_tim'] ?? ''));
        $kapten = trim((string) ($data['nama_kapten'] ?? $data['kapten'] ?? ''));
        if (empty($idGame) || empty(trim((string) ($data['nama_tim'] ?? ''))) || $tag === '' || $kapten === '' || empty(trim((string) ($data['kontak'] ?? '')))) {
            Response::json(false, 'Cabang game, nama tim, singkatan tim, kapten, dan kontak wajib diisi', null, 400);
        }
        try {
            $id = $this->service->create($data);
            Response::json(true, 'Tim berhasil ditambahkan', ['id' => $id, 'id_tim' => $id], 201);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menambahkan tim');
        }
    }

    public function update(int $id): void {
        $existing = $this->service->getById($id);
        if (!$existing) {
            Response::json(false, 'Data tim tidak ditemukan', null, 404);
        }
        $input = Request::json();
        $data = array_merge($existing, $input);
        $data['id_game'] = $input['id_cabang'] ?? $input['id_game'] ?? $existing['id_game'];
        $data['id_cabang'] = $data['id_game'];
        $data['singkatan_tim'] = trim((string) ($input['tag'] ?? $input['singkatan_tim'] ?? $existing['singkatan_tim'] ?? ''));
        $data['tag'] = $data['singkatan_tim'];
        $data['kapten'] = trim((string) ($input['nama_kapten'] ?? $input['kapten'] ?? $existing['kapten'] ?? ''));
        $data['nama_kapten'] = $data['kapten'];
        if (empty($data['id_game']) || empty(trim((string) ($data['nama_tim'] ?? ''))) || $data['singkatan_tim'] === '' || $data['kapten'] === '' || empty(trim((string) ($data['kontak'] ?? '')))) {
            Response::json(false, 'Cabang game, nama tim, singkatan tim, kapten, dan kontak wajib diisi', null, 400);
        }
        try {
            $this->service->update($id, $data);
            Response::json(true, 'Tim berhasil diperbarui', ['id' => $id, 'id_tim' => $id]);
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal memperbarui tim');
        }
    }

    public function destroy(int $id): void {
        try {
            if (!$this->service->delete($id)) {
                Response::json(false, 'Data tim tidak ditemukan', null, 404);
            }
            Response::json(true, 'Tim berhasil dihapus');
        } catch (PDOException $e) {
            Response::databaseError($e, 'Gagal menghapus tim');
        }
    }
}
