<?php
namespace App\Controller;

use App\Core\Auth;
use App\Core\Response;
use App\Service\ReportService;
use Throwable;

class ReportController {
    private ?ReportService $service = null;

    private function getService(): ReportService {
        return $this->service ??= new ReportService();
    }

    public function arusKas(): void {
        try {
            Auth::requireKasAccess();

            $limit = isset($_GET['limit']) ? max(1, min(5000, (int) $_GET['limit'])) : 100;
            if (isset($_GET['offset'])) {
                $offset = max(0, (int) $_GET['offset']);
            } elseif (isset($_GET['page'])) {
                $offset = (max(1, (int) $_GET['page']) - 1) * $limit;
            } else {
                $offset = 0;
            }

            $tanggalAwal = $_GET['tanggal_awal'] ?? $_GET['start_date'] ?? $_GET['awal'] ?? null;
            $tanggalAkhir = $_GET['tanggal_akhir'] ?? $_GET['end_date'] ?? $_GET['akhir'] ?? null;

            $tanggalAwal = is_string($tanggalAwal) ? trim($tanggalAwal) : null;
            $tanggalAkhir = is_string($tanggalAkhir) ? trim($tanggalAkhir) : null;

            $data = $this->getService()->getArusKas($limit, $offset, $tanggalAwal ?: null, $tanggalAkhir ?: null);
            Response::json(true, 'Laporan arus kas berhasil dimuat', $data);
        } catch (Throwable $e) {
            Response::json(false, 'Gagal memuat laporan arus kas: ' . $e->getMessage(), null, 500);
        }
    }

    public function kompetisi(): void {
        try {
            $data = $this->getService()->getKompetisi();
            Response::json(true, 'Laporan statistik kompetisi berhasil dimuat', $data);
        } catch (Throwable $e) {
            Response::json(false, 'Gagal memuat laporan statistik kompetisi: ' . $e->getMessage(), null, 500);
        }
    }
}
