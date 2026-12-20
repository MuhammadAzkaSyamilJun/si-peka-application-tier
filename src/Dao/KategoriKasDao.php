<?php
namespace App\Dao;

class KategoriKasDao extends BaseDao {
    protected string $table = 'kategori_kas';

    public function insert(array $data): int {
        $sql = "INSERT INTO kategori_kas (nama_kategori, jenis, keterangan) VALUES (:nama_kategori, :jenis, :keterangan)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nama_kategori' => $data['nama_kategori'],
            ':jenis'         => strtoupper($data['jenis']),
            ':keterangan'    => $data['keterangan'] ?? null
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $sql = "UPDATE kategori_kas SET nama_kategori = :nama_kategori, jenis = :jenis, keterangan = :keterangan WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'            => $id,
            ':nama_kategori' => $data['nama_kategori'],
            ':jenis'         => strtoupper($data['jenis']),
            ':keterangan'    => $data['keterangan'] ?? null
        ]);
    }
}