<?php
namespace App\Dao;

class MetodePembayaranDao extends BaseDao {
    protected string $table = 'metode_pembayaran';

    public function insert(array $data): int {
        $sql = "INSERT INTO metode_pembayaran (keterangan, beban_persen)
                VALUES (:keterangan, :beban_persen)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':keterangan'   => $data['keterangan'],
            ':beban_persen' => $data['beban_persen'] ?? 0.00
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $sql = "UPDATE metode_pembayaran
                SET keterangan = :keterangan, beban_persen = :beban_persen
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'           => $id,
            ':keterangan'   => $data['keterangan'],
            ':beban_persen' => $data['beban_persen'] ?? 0.00
        ]);
    }
}
