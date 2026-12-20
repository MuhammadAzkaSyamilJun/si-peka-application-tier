<?php
namespace App\Dao;

use PDO;

class ReportDao extends BaseDao {
    protected string $table = 'kas_transaksi';

    public function getArusKasSummary(?string $tanggalAwal = null, ?string $tanggalAkhir = null): array {
        [$whereSql, $params] = $this->buildDateFilter('kt.tanggal', $tanggalAwal, $tanggalAkhir);

        $sql = "SELECT
                    COUNT(*) AS total_transaksi,
                    COALESCE(SUM(kt.kas_masuk), 0) AS total_pemasukan,
                    COALESCE(SUM(kt.kas_keluar), 0) AS total_pengeluaran,
                    COALESCE(SUM(kt.biaya_admin), 0) AS total_biaya_admin,
                    COALESCE(SUM(kt.nominal_bersih), 0) AS saldo_akhir
                FROM kas_transaksi kt
                {$whereSql}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        return [
            'total_transaksi'   => (int) ($row['total_transaksi'] ?? 0),
            'total_pemasukan'   => round((float) ($row['total_pemasukan'] ?? 0), 2),
            'total_pengeluaran' => round((float) ($row['total_pengeluaran'] ?? 0), 2),
            'total_biaya_admin' => round((float) ($row['total_biaya_admin'] ?? 0), 2),
            'saldo_akhir'       => round((float) ($row['saldo_akhir'] ?? 0), 2),
        ];
    }

    public function getArusKasPerKategori(?string $tanggalAwal = null, ?string $tanggalAkhir = null): array {
        [$whereSql, $params] = $this->buildDateFilter('kt.tanggal', $tanggalAwal, $tanggalAkhir);

        $sql = "SELECT
                    kk.id,
                    kk.nama_kategori,
                    kk.jenis,
                    COUNT(kt.id) AS jumlah_transaksi,
                    COALESCE(SUM(kt.kas_masuk), 0) AS total_masuk,
                    COALESCE(SUM(kt.kas_keluar), 0) AS total_keluar,
                    COALESCE(SUM(kt.nominal_bersih), 0) AS total_bersih
                FROM kategori_kas kk
                LEFT JOIN kas_transaksi kt ON kt.id_kategori_kas = kk.id" .
                ($whereSql !== '' ? ' AND ' . substr($whereSql, 6) : '') . "
                GROUP BY kk.id, kk.nama_kategori, kk.jenis
                ORDER BY kk.jenis ASC, kk.nama_kategori ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(static function (array $r): array {
            return [
                'id'               => (int) $r['id'],
                'nama_kategori'    => $r['nama_kategori'],
                'jenis'            => $r['jenis'],
                'jumlah_transaksi' => (int) $r['jumlah_transaksi'],
                'total_masuk'      => round((float) $r['total_masuk'], 2),
                'total_keluar'     => round((float) $r['total_keluar'], 2),
                'total_bersih'     => round((float) $r['total_bersih'], 2),
            ];
        }, $rows);
    }

    public function getArusKasTransaksi(
        int $limit = 100,
        int $offset = 0,
        ?string $tanggalAwal = null,
        ?string $tanggalAkhir = null
    ): array {
        [$whereSql, $params] = $this->buildDateFilter('kt.tanggal', $tanggalAwal, $tanggalAkhir);

        $sql = "SELECT kt.*,
                       kk.nama_kategori, kk.jenis,
                       mp.keterangan AS metode_pembayaran, COALESCE(mp.beban_persen, 0) AS beban_persen,
                       u.nama AS pencatat
                FROM kas_transaksi kt
                LEFT JOIN kategori_kas kk ON kt.id_kategori_kas = kk.id
                LEFT JOIN metode_pembayaran mp ON kt.id_metode_pembayaran = mp.id
                LEFT JOIN user u ON kt.id_user = u.id
                {$whereSql}
                ORDER BY kt.tanggal DESC, kt.waktu DESC, kt.id DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getKompetisiSummary(): array {
        $totalCabangGame = (int) $this->db->query("SELECT COUNT(*) FROM cabang_game")->fetchColumn();
        $totalTurnamen   = (int) $this->db->query("SELECT COUNT(*) FROM pengaturan_turnamen")->fetchColumn();
        $totalFase       = (int) $this->db->query("SELECT COUNT(*) FROM fase_kompetisi")->fetchColumn();
        $totalPemain     = (int) $this->db->query("SELECT COUNT(*) FROM pemain")->fetchColumn();

        $timRow = $this->db->query("
            SELECT
                COUNT(*) AS total_tim,
                SUM(CASE WHEN status_bayar = 'LUNAS' THEN 1 ELSE 0 END) AS tim_lunas,
                SUM(CASE WHEN status_bayar = 'BELUM_LUNAS' THEN 1 ELSE 0 END) AS tim_belum_lunas
            FROM tim
        ")->fetch() ?: [];

        $matchRow = $this->db->query("
            SELECT
                COUNT(*) AS total_pertandingan,
                SUM(CASE WHEN status_match = 'SELESAI' THEN 1 ELSE 0 END) AS pertandingan_selesai,
                SUM(CASE WHEN status_match = 'LIVE' THEN 1 ELSE 0 END) AS pertandingan_live,
                SUM(CASE WHEN status_match = 'TERJADWAL' THEN 1 ELSE 0 END) AS pertandingan_terjadwal
            FROM pertandingan
        ")->fetch() ?: [];

        return [
            'total_cabang_game'      => $totalCabangGame,
            'total_turnamen'         => $totalTurnamen,
            'total_fase'             => $totalFase,
            'total_tim'              => (int) ($timRow['total_tim'] ?? 0),
            'tim_lunas'              => (int) ($timRow['tim_lunas'] ?? 0),
            'tim_belum_lunas'        => (int) ($timRow['tim_belum_lunas'] ?? 0),
            'total_pemain'           => $totalPemain,
            'total_pertandingan'     => (int) ($matchRow['total_pertandingan'] ?? 0),
            'pertandingan_selesai'   => (int) ($matchRow['pertandingan_selesai'] ?? 0),
            'pertandingan_live'      => (int) ($matchRow['pertandingan_live'] ?? 0),
            'pertandingan_terjadwal' => (int) ($matchRow['pertandingan_terjadwal'] ?? 0),
        ];
    }

    public function getTurnamenStats(): array {
        $sql = "SELECT
                    pt.id,
                    pt.id_game,
                    pt.nama_turnamen,
                    cg.nama_game,
                    cg.singkatan AS singkatan_game,
                    COALESCE(f.total_fase, 0) AS total_fase,
                    COALESCE(m.total_pertandingan, 0) AS total_pertandingan,
                    COALESCE(m.pertandingan_selesai, 0) AS pertandingan_selesai,
                    COALESCE(m.pertandingan_live, 0) AS pertandingan_live,
                    COALESCE(m.pertandingan_terjadwal, 0) AS pertandingan_terjadwal
                FROM pengaturan_turnamen pt
                LEFT JOIN cabang_game cg ON pt.id_game = cg.id
                LEFT JOIN (
                    SELECT id_turnamen, COUNT(*) AS total_fase
                    FROM fase_kompetisi
                    GROUP BY id_turnamen
                ) f ON f.id_turnamen = pt.id
                LEFT JOIN (
                    SELECT
                        fk.id_turnamen,
                        COUNT(p.id) AS total_pertandingan,
                        SUM(CASE WHEN p.status_match = 'SELESAI' THEN 1 ELSE 0 END) AS pertandingan_selesai,
                        SUM(CASE WHEN p.status_match = 'LIVE' THEN 1 ELSE 0 END) AS pertandingan_live,
                        SUM(CASE WHEN p.status_match = 'TERJADWAL' THEN 1 ELSE 0 END) AS pertandingan_terjadwal
                    FROM fase_kompetisi fk
                    LEFT JOIN pertandingan p ON p.id_fase = fk.id
                    GROUP BY fk.id_turnamen
                ) m ON m.id_turnamen = pt.id
                ORDER BY pt.id ASC";
        $rows = $this->db->query($sql)->fetchAll();

        return array_map(static function (array $r): array {
            return [
                'id'                     => (int) $r['id'],
                'id_game'                => (int) $r['id_game'],
                'nama_turnamen'          => $r['nama_turnamen'],
                'nama_game'              => $r['nama_game'],
                'singkatan_game'         => $r['singkatan_game'],
                'total_fase'             => (int) $r['total_fase'],
                'total_pertandingan'     => (int) $r['total_pertandingan'],
                'pertandingan_selesai'   => (int) $r['pertandingan_selesai'],
                'pertandingan_live'      => (int) $r['pertandingan_live'],
                'pertandingan_terjadwal' => (int) $r['pertandingan_terjadwal'],
            ];
        }, $rows);
    }

    public function getCabangGameStats(): array {
        $sql = "SELECT
                    cg.id,
                    cg.nama_game,
                    cg.singkatan,
                    cg.biaya_registrasi,
                    COALESCE(t.total_tim, 0) AS total_tim,
                    COALESCE(t.tim_lunas, 0) AS tim_lunas,
                    COALESCE(t.tim_belum_lunas, 0) AS tim_belum_lunas,
                    COALESCE(pm.total_pemain, 0) AS total_pemain
                FROM cabang_game cg
                LEFT JOIN (
                    SELECT
                        id_game,
                        COUNT(*) AS total_tim,
                        SUM(CASE WHEN status_bayar = 'LUNAS' THEN 1 ELSE 0 END) AS tim_lunas,
                        SUM(CASE WHEN status_bayar = 'BELUM_LUNAS' THEN 1 ELSE 0 END) AS tim_belum_lunas
                    FROM tim
                    GROUP BY id_game
                ) t ON t.id_game = cg.id
                LEFT JOIN (
                    SELECT ti.id_game, COUNT(p.id) AS total_pemain
                    FROM pemain p
                    INNER JOIN tim ti ON ti.id = p.id_tim
                    GROUP BY ti.id_game
                ) pm ON pm.id_game = cg.id
                ORDER BY cg.id ASC";
        $rows = $this->db->query($sql)->fetchAll();

        return array_map(static function (array $r): array {
            return [
                'id'               => (int) $r['id'],
                'nama_game'        => $r['nama_game'],
                'singkatan'        => $r['singkatan'],
                'biaya_registrasi' => round((float) $r['biaya_registrasi'], 2),
                'total_tim'        => (int) $r['total_tim'],
                'tim_lunas'        => (int) $r['tim_lunas'],
                'tim_belum_lunas'  => (int) $r['tim_belum_lunas'],
                'total_pemain'     => (int) $r['total_pemain'],
            ];
        }, $rows);
    }

    private function buildDateFilter(string $column, ?string $tanggalAwal, ?string $tanggalAkhir): array {
        $conditions = [];
        $params = [];

        if ($tanggalAwal !== null && $tanggalAwal !== '') {
            $conditions[] = "{$column} >= :tanggal_awal";
            $params[':tanggal_awal'] = $tanggalAwal;
        }
        if ($tanggalAkhir !== null && $tanggalAkhir !== '') {
            $conditions[] = "{$column} <= :tanggal_akhir";
            $params[':tanggal_akhir'] = $tanggalAkhir;
        }

        $whereSql = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';
        return [$whereSql, $params];
    }
}
