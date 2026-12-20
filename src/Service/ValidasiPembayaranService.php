<?php
namespace App\Service;

use App\Dao\KasTransaksiDao;
use App\Dao\ValidasiPembayaranDao;
use InvalidArgumentException;

class ValidasiPembayaranService extends BaseService {
    private const ALLOWED_STATUS = ['PENDING', 'TERVALIDASI', 'DITOLAK'];
    private KasTransaksiDao $kasDao;

    public function __construct() {
        $this->dao = new ValidasiPembayaranDao();
        $this->kasDao = new KasTransaksiDao();
    }

    public function getAll(int $limit = 500, int $offset = 0): array {
        return $this->dao->findAllDetailed($limit, $offset);
    }

    public function getDetailedById(int $id): ?array {
        return $this->dao->findByIdDetailed($id);
    }

    private function normalizeStatus(string $status): string {
        $normalized = strtoupper(trim($status));
        if ($normalized === '' || $normalized === 'MENUNGGU') {
            $normalized = 'PENDING';
        }
        if (!in_array($normalized, self::ALLOWED_STATUS, true)) {
            throw new InvalidArgumentException('Status validasi harus PENDING, TERVALIDASI, atau DITOLAK');
        }
        return $normalized;
    }

    public function create(array $data): int {
        $status = $this->normalizeStatus((string) ($data['status_validasi'] ?? 'PENDING'));
        $data['status_validasi'] = $status;

        $this->dao->beginTransaction();
        try {
            $id = $this->dao->insert($data);
            if ($status === 'TERVALIDASI') {
                $this->dao->setTimStatusBayar((int) $data['id_tim'], 'LUNAS', 1);
                $this->recordKasIfNeeded(
                    $id,
                    (int) $data['id_tim'],
                    (int) $data['id_metode_pembayaran'],
                    (float) $data['nominal'],
                    (int) ($data['id_user_validator'] ?? 1)
                );
            }
            $this->dao->commit();
        } catch (\Throwable $e) {
            $this->dao->rollBack();
            throw $e;
        }

        $this->broadcastRealtime('VALIDASI_UPDATED', ['id' => $id, 'status' => $status]);
        return $id;
    }

    public function verifikasi(int $id, string $status, ?int $idValidator = null): bool {
        $row = $this->dao->findById($id);
        if (!$row) {
            return false;
        }

        $status = $this->normalizeStatus($status);
        $validatorToSave = $idValidator ?? ($row['id_user_validator'] !== null ? (int) $row['id_user_validator'] : null);
        $this->dao->beginTransaction();
        try {
            $ok = $this->dao->updateStatusValidasi($id, $status, $validatorToSave);
            if ($ok && $status === 'TERVALIDASI') {
                $this->dao->setTimStatusBayar((int) $row['id_tim'], 'LUNAS', 1);
                $this->recordKasIfNeeded(
                    $id,
                    (int) $row['id_tim'],
                    (int) $row['id_metode_pembayaran'],
                    (float) $row['nominal'],
                    (int) ($validatorToSave ?? 1)
                );
            } elseif ($ok && $status === 'DITOLAK') {
                $this->dao->setTimStatusBayar((int) $row['id_tim'], 'BELUM_LUNAS', 0);
            }
            $this->dao->commit();
        } catch (\Throwable $e) {
            $this->dao->rollBack();
            throw $e;
        }

        $this->broadcastRealtime('VALIDASI_UPDATED', ['id' => $id, 'status' => $status]);
        return $ok;
    }

    private function recordKasIfNeeded(int $idValidasi, int $idTim, int $idMetode, float $nominal, int $idUser): void {
        if ($this->dao->existsKasForValidasi($idValidasi)) {
            return;
        }
        $tanggal = date('Y-m-d');
        $noTrx = 'KAS-IN-' . date('Ymd') . '-' . str_pad((string) random_int(100, 999), 3, '0', STR_PAD_LEFT);
        $this->kasDao->insert([
            'no_transaksi'         => $noTrx,
            'tanggal'              => $tanggal,
            'waktu'                => date('H:i:s'),
            'id_kategori_kas'      => $this->dao->findKategoriRegistrasiId(),
            'id_metode_pembayaran' => $idMetode,
            'id_validasi'          => $idValidasi,
            'id_user'              => $idUser > 0 ? $idUser : 1,
            'keterangan'           => 'Registrasi Tim ' . $this->dao->findTimLabel($idTim),
            'kas_masuk'            => $nominal,
            'kas_keluar'           => 0
        ]);
        $this->broadcastRealtime('KAS_UPDATED', ['action' => 'CREATE', 'id_validasi' => $idValidasi]);
    }
}
