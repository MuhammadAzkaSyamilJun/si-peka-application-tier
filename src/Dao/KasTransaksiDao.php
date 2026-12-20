<?php
namespace App\Dao;

use PDO;

class KasTransaksiDao extends BaseDao {
    protected string $table = 'kas_transaksi';

    public function findAllDetailed(int $limit = 500, int $offset = 0): array {
        $sql = "SELECT kt.*,
                       kk.nama_kategori, kk.jenis,
                       mp.keterangan AS metode_pembayaran, COALESCE(mp.beban_persen, 0) AS beban_persen,
                       u.nama AS pencatat,
                       ROUND((kt.kas_masuk * (COALESCE(mp.beban_persen, 0) / 100)), 2) AS biaya_admin,
                       ROUND((kt.kas_masuk - (kt.kas_masuk * (COALESCE(mp.beban_persen, 0) / 100)) - kt.kas_keluar), 2) AS nominal_bersih
                FROM kas_transaksi kt
                LEFT JOIN kategori_kas kk ON kt.id_kategori_kas = kk.id
                LEFT JOIN metode_pembayaran mp ON kt.id_metode_pembayaran = mp.id
                LEFT JOIN user u ON kt.id_user = u.id
                ORDER BY kt.tanggal DESC, kt.waktu DESC, kt.id DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findByIdDetailed(int $id): ?array {
        $sql = "SELECT kt.*,
                       kk.nama_kategori, kk.jenis,
                       mp.keterangan AS metode_pembayaran, COALESCE(mp.beban_persen, 0) AS beban_persen,
                       u.nama AS pencatat,
                       ROUND((kt.kas_masuk * (COALESCE(mp.beban_persen, 0) / 100)), 2) AS biaya_admin,
                       ROUND((kt.kas_masuk - (kt.kas_masuk * (COALESCE(mp.beban_persen, 0) / 100)) - kt.kas_keluar), 2) AS nominal_bersih
                FROM kas_transaksi kt
                LEFT JOIN kategori_kas kk ON kt.id_kategori_kas = kk.id
                LEFT JOIN metode_pembayaran mp ON kt.id_metode_pembayaran = mp.id
                LEFT JOIN user u ON kt.id_user = u.id
                WHERE kt.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function getBebanPersen(int $idMetode): float {
        $stmt = $this->db->prepare("SELECT beban_persen FROM metode_pembayaran WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $idMetode]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (float) $val : 0.0;
    }

    public function insert(array $data): int {
        $kasMasuk = (float) ($data['kas_masuk'] ?? 0);
        $kasKeluar = (float) ($data['kas_keluar'] ?? 0);
        $idMetode = (int) $data['id_metode_pembayaran'];
        $bebanPersen = $this->getBebanPersen($idMetode);
        $biayaAdmin = round($kasMasuk * ($bebanPersen / 100), 2);
        $nominalBersih = round($kasMasuk - $biayaAdmin - $kasKeluar, 2);

        $sql = "INSERT INTO kas_transaksi
                (no_transaksi, tanggal, waktu, id_kategori_kas, id_metode_pembayaran, id_validasi, id_user, keterangan, kas_masuk, kas_keluar, biaya_admin, nominal_bersih)
                VALUES (:no_transaksi, :tanggal, :waktu, :id_kategori_kas, :id_metode_pembayaran, :id_validasi, :id_user, :keterangan, :kas_masuk, :kas_keluar, :biaya_admin, :nominal_bersih)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':no_transaksi'         => $data['no_transaksi'],
            ':tanggal'              => $data['tanggal'],
            ':waktu'                => $data['waktu'] ?? date('H:i:s'),
            ':id_kategori_kas'      => (int) $data['id_kategori_kas'],
            ':id_metode_pembayaran' => $idMetode,
            ':id_validasi'          => isset($data['id_validasi']) && $data['id_validasi'] !== '' ? (int) $data['id_validasi'] : null,
            ':id_user'              => (int) ($data['id_user'] ?? 1),
            ':keterangan'           => $data['keterangan'] ?? '',
            ':kas_masuk'            => $kasMasuk,
            ':kas_keluar'           => $kasKeluar,
            ':biaya_admin'          => $biayaAdmin,
            ':nominal_bersih'       => $nominalBersih
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $kasMasuk = (float) ($data['kas_masuk'] ?? 0);
        $kasKeluar = (float) ($data['kas_keluar'] ?? 0);
        $idMetode = (int) $data['id_metode_pembayaran'];
        $bebanPersen = $this->getBebanPersen($idMetode);
        $biayaAdmin = round($kasMasuk * ($bebanPersen / 100), 2);
        $nominalBersih = round($kasMasuk - $biayaAdmin - $kasKeluar, 2);

        $sql = "UPDATE kas_transaksi
                SET tanggal = :tanggal, waktu = :waktu, id_kategori_kas = :id_kategori_kas,
                    id_metode_pembayaran = :id_metode_pembayaran, keterangan = :keterangan,
                    kas_masuk = :kas_masuk, kas_keluar = :kas_keluar,
                    biaya_admin = :biaya_admin, nominal_bersih = :nominal_bersih
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'                   => $id,
            ':tanggal'              => $data['tanggal'],
            ':waktu'                => $data['waktu'] ?? date('H:i:s'),
            ':id_kategori_kas'      => (int) $data['id_kategori_kas'],
            ':id_metode_pembayaran' => $idMetode,
            ':keterangan'           => $data['keterangan'] ?? '',
            ':kas_masuk'            => $kasMasuk,
            ':kas_keluar'           => $kasKeluar,
            ':biaya_admin'          => $biayaAdmin,
            ':nominal_bersih'       => $nominalBersih
        ]);
    }
}
