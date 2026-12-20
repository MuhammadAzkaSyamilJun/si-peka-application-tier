<?php
namespace App\Dao;

use PDO;

class ValidasiPembayaranDao extends BaseDao {
    protected string $table = 'validasi_pembayaran';

    public function findAllDetailed(int $limit = 500, int $offset = 0): array {
        $sql = "SELECT vp.*,
                       t.nama_tim,
                       cg.singkatan AS cabang_game,
                       mp.keterangan AS metode_bayar,
                       u.nama AS validator
                FROM validasi_pembayaran vp
                LEFT JOIN tim t ON vp.id_tim = t.id
                LEFT JOIN cabang_game cg ON t.id_game = cg.id
                LEFT JOIN metode_pembayaran mp ON vp.id_metode_pembayaran = mp.id
                LEFT JOIN user u ON vp.id_user_validator = u.id
                ORDER BY vp.id DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findByIdDetailed(int $id): ?array {
        $sql = "SELECT vp.*,
                       t.nama_tim,
                       cg.singkatan AS cabang_game,
                       mp.keterangan AS metode_bayar,
                       u.nama AS validator
                FROM validasi_pembayaran vp
                LEFT JOIN tim t ON vp.id_tim = t.id
                LEFT JOIN cabang_game cg ON t.id_game = cg.id
                LEFT JOIN metode_pembayaran mp ON vp.id_metode_pembayaran = mp.id
                LEFT JOIN user u ON vp.id_user_validator = u.id
                WHERE vp.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function insert(array $data): int {
        $status = strtoupper(trim((string) ($data['status_validasi'] ?? 'PENDING')));
        if ($status === 'MENUNGGU' || $status === '') {
            $status = 'PENDING';
        }
        $sql = "INSERT INTO validasi_pembayaran
                (no_pembayaran, id_tim, id_metode_pembayaran, tanggal_bayar, nominal, status_validasi, id_user_validator)
                VALUES (:no_pembayaran, :id_tim, :id_metode_pembayaran, :tanggal_bayar, :nominal, :status_validasi, :id_user_validator)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':no_pembayaran'        => $data['no_pembayaran'],
            ':id_tim'               => (int) $data['id_tim'],
            ':id_metode_pembayaran' => (int) $data['id_metode_pembayaran'],
            ':tanggal_bayar'        => $data['tanggal_bayar'] ?? date('Y-m-d'),
            ':nominal'              => $data['nominal'],
            ':status_validasi'      => $status,
            ':id_user_validator'    => isset($data['id_user_validator']) && $data['id_user_validator'] !== ''
                ? (int) $data['id_user_validator']
                : null
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateStatusValidasi(int $id, string $status, ?int $idValidator): bool {
        $sql = "UPDATE validasi_pembayaran
                SET status_validasi = :status, id_user_validator = :validator
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'        => $id,
            ':status'    => $status,
            ':validator' => $idValidator
        ]);
    }

    public function setTimStatusBayar(int $idTim, string $statusBayar, int $active = 1): bool {
        $stmt = $this->db->prepare("UPDATE tim SET status_bayar = :status, active = :active WHERE id = :id_tim");
        return $stmt->execute([
            ':status' => $statusBayar,
            ':active' => $active,
            ':id_tim' => $idTim
        ]);
    }

    public function findTimLabel(int $idTim): string {
        $stmt = $this->db->prepare(
            "SELECT t.nama_tim, cg.singkatan FROM tim t LEFT JOIN cabang_game cg ON t.id_game = cg.id WHERE t.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $idTim]);
        $row = $stmt->fetch();
        return $row ? "{$row['nama_tim']} ({$row['singkatan']})" : "Tim #{$idTim}";
    }

    public function existsKasForValidasi(int $idValidasi): bool {
        $stmt = $this->db->prepare("SELECT 1 FROM kas_transaksi WHERE id_validasi = :id LIMIT 1");
        $stmt->execute([':id' => $idValidasi]);
        return (bool) $stmt->fetchColumn();
    }

    public function findKategoriRegistrasiId(): int {
        $stmt = $this->db->query(
            "SELECT id FROM kategori_kas WHERE jenis = 'MASUK' AND nama_kategori LIKE '%Registrasi%' ORDER BY id ASC LIMIT 1"
        );
        $id = $stmt->fetchColumn();
        return $id ? (int) $id : 1;
    }
}
