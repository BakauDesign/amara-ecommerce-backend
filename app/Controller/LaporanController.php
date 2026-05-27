<?php

namespace App\Controller;

use App\Service\LaporanService;
use App\Middleware\AuthMiddleware;
use Exception;

class LaporanController extends ParentController
{
    private LaporanService $laporanService;

    public function __construct(LaporanService $laporanService)
    {
        $this->laporanService = $laporanService;
    }

    /**
     * Endpoint: Mendownload Laporan Transaksi Excel (GET)
     * URL: /api/seller/reports/transactions/excel
     */
    public function downloadTransaksiExcel(): void
    {
        try {
            // 1. Pastikan yang mendownload adalah Seller / Admin
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Akses khusus seller ditolak.", 403);
            }

            // 2. Generate file Excel melalui Service
            $temp_file = $this->laporanService->generateLaporanExcel();

            // 3. Siapkan header HTTP untuk memicu unduhan file Excel di Browser
            $filename = 'Laporan_Transaksi_Amara_' . date('Y-m-d') . '.xlsx';
            
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            
            // 4. Baca file temp, kirim outputnya, lalu hapus file temp-nya
            readfile($temp_file);
            unlink($temp_file);
            
            // Hentikan eksekusi script agar tidak ada karakter tambahan di output
            exit;

        } catch (Exception $e) {
            $rawCode = $e->getCode();
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }
}