<?php

namespace App\Service;

use App\Repository\TransaksiRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Exception;

class LaporanService
{
    private TransaksiRepository $transaksiRepository;

    public function __construct(TransaksiRepository $transaksiRepository)
    {
        $this->transaksiRepository = $transaksiRepository;
    }

    /**
     * Generate file Excel laporan transaksi
     * Mengembalikan path ke file sementara (temp file) untuk diunduh
     */
    public function generateLaporanExcel(): string
    {
        // 1. Ambil seluruh data transaksi dari repository (Kamu bisa menambahkan filter tanggal/status di masa depan)
        $transaksis = $this->transaksiRepository->findAll();

        if (empty($transaksis)) {
            throw new Exception("Tidak ada data transaksi untuk diekspor.", 404);
        }

        // 2. Inisialisasi PhpSpreadsheet
        $spreadsheet = new Spreadsheet();
        
        // --- SHEET 1: DATA TRANSAKSI ---
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Transaksi');

        // Header Style Definition
        $headerStyleArray = [
            'font' => [
                'bold' => true,
                'color' => ['argb' => Color::COLOR_WHITE],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'style' => Border::BORDER_THIN,
                ],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1E3A8A'], // Dark Blue theme Amara
            ],
        ];

        // Judul Laporan
        $sheet->setCellValue('A1', 'AMARA ECOMMERCE - LAPORAN TRANSAKSI KESELURUHAN');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'Diekspor pada: ' . date('d M Y H:i:s'));

        // Header Kolom
        $headers = ['A4' => 'ID Transaksi', 'B4' => 'Invoice', 'C4' => 'No. Resi', 'D4' => 'Tanggal', 'E4' => 'ID Customer', 'F4' => 'Total Belanja', 'G4' => 'Status'];
        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }
        $sheet->getStyle('A4:G4')->applyFromArray($headerStyleArray);

        // Populate Data
        $row = 5;
        foreach ($transaksis as $trx) {
            $sheet->setCellValue('A' . $row, $trx->id_transaksi);
            $sheet->setCellValue('B' . $row, $trx->invoice);
            $sheet->setCellValue('C' . $row, $trx->no_resi ?? '-');
            $sheet->setCellValue('D' . $row, $trx->tanggal);
            $sheet->setCellValue('E' . $row, $trx->id_customer);
            
            // Format currency untuk Total Belanja
            $sheet->setCellValue('F' . $row, $trx->total_belanja);
            $sheet->getStyle('F' . $row)->getNumberFormat()->setFormatCode('"Rp"#,##0_-');
            
            $sheet->setCellValue('G' . $row, $trx->status);
            
            // Pewarnaan status yang dinamis
            $statusColor = 'FFFFFFFF'; // Default White
            if ($trx->status === 'Selesai') $statusColor = 'FFD1FAE5'; // Soft Green
            if ($trx->status === 'Dibatalkan') $statusColor = 'FFFEE2E2'; // Soft Red
            if ($trx->status === 'Diproses') $statusColor = 'FFFEF3C7'; // Soft Yellow
            
            $sheet->getStyle('G' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($statusColor);
            
            // Tambahkan border thin untuk seluruh sel data
            $sheet->getStyle("A{$row}:G{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

            $row++;
        }

        // Auto-size kolom agar rapi
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // 3. Simpan ke file sementara (tempnam)
        $writer = new Xlsx($spreadsheet);
        $temp_file = tempnam(sys_get_temp_dir(), 'excel');
        $writer->save($temp_file);

        return $temp_file;
    }
}