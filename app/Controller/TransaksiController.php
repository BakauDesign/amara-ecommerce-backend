<?php

namespace App\Controller;

use App\Service\TransaksiService;
use App\Middleware\AuthMiddleware;
use Exception;

class TransaksiController extends ParentController
{
    private TransaksiService $transaksiService;

    public function __construct(TransaksiService $transaksiService)
    {
        $this->transaksiService = $transaksiService;
    }

    // =================================================================
    // BAGIAN 1: ENDPOINT KHUSUS CUSTOMER
    // =================================================================

    /**
     * Endpoint: Eksekusi Checkout Keranjang (POST)
     * URL: /api/customer/checkout
     */
    public function checkout(): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses khusus customer ditolak.", 403);
            }

            $id_customer = (int)$decoded->id_customer;
            
            // Panggil fungsi checkout dari Service
            $result = $this->transaksiService->checkout($id_customer);

            $this->sendResponse(201, true, "Checkout berhasil! Pesanan Anda sedang diproses.", $result);
        } catch (Exception $e) {
            $rawCode = $e->getCode();
            
            // Validasi: Pastikan berupa angka dan berada di rentang HTTP Status Code yang valid (100-599)
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Melihat riwayat seluruh pesanan customer (GET)
     * URL: /api/customer/transactions
     */
    public function getCustomerHistory(): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses khusus customer ditolak.", 403);
            }

            $id_customer = (int)$decoded->id_customer;
            $transactions = $this->transaksiService->getCustomerTransactions($id_customer);

            $this->sendResponse(200, true, "Riwayat pesanan berhasil dimuat.", $transactions);
        } catch (Exception $e) {
           $rawCode = $e->getCode();
            
            // Validasi: Pastikan berupa angka dan berada di rentang HTTP Status Code yang valid (100-599)
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Melihat detail spesifik satu pesanan customer (GET)
     * URL: /api/customer/transactions/([0-9]+)
     */
    public function getCustomerTransactionDetail(int $id): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses khusus customer ditolak.", 403);
            }

            $id_customer = (int)$decoded->id_customer;
            // Kirim $id_customer juga sebagai lapis pengamanan agar tidak bisa mengintip pesanan orang lain
            $transaction = $this->transaksiService->getTransactionDetail($id, $id_customer);

            $this->sendResponse(200, true, "Detail pesanan berhasil dimuat.", $transaction);
        } catch (Exception $e) {
            $rawCode = $e->getCode();
            
            // Validasi: Pastikan berupa angka dan berada di rentang HTTP Status Code yang valid (100-599)
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    // =================================================================
    // BAGIAN 2: ENDPOINT KHUSUS SELLER
    // =================================================================

    /**
     * Endpoint: Mendapatkan data statistik pendapatan untuk Chart Dasbor Seller (GET)
     * URL: /api/seller/transactions/chart-revenue
     */
    public function getRevenueChart(): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Akses khusus seller ditolak.", 403);
            }

            $chartData = $this->transaksiService->getRevenueChartStats();

            $this->sendResponse(200, true, "Data chart pendapatan berhasil dimuat.", $chartData);
        } catch (Exception $e) {
            $rawCode = $e->getCode();
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Melihat seluruh transaksi masuk (GET)
     * URL: /api/seller/transactions
     */
    public function getAllTransactions(): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Akses khusus seller ditolak.", 403);
            }

            $transactions = $this->transaksiService->getAllTransactions();

            $this->sendResponse(200, true, "Seluruh data pesanan berhasil dimuat.", $transactions);
        } catch (Exception $e) {
            $rawCode = $e->getCode();
            
            // Validasi: Pastikan berupa angka dan berada di rentang HTTP Status Code yang valid (100-599)
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Mendapatkan statistik dasbor Seller (GET)
     * URL: /api/seller/statistics
     */
    public function getStatistics(): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Akses khusus seller ditolak.", 403);
            }

            $stats = $this->transaksiService->getSellerDashboardStats();

            $this->sendResponse(200, true, "Statistik dasbor berhasil dimuat.", $stats);
        } catch (Exception $e) {
            $rawCode = $e->getCode();
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Melihat detail spesifik pesanan masuk (GET)
     * URL: /api/seller/transactions/([0-9]+)
     */
    public function getSellerTransactionDetail(int $id): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Akses khusus seller ditolak.", 403);
            }

            $transaction = $this->transaksiService->getTransactionDetail($id);

            $this->sendResponse(200, true, "Detail pesanan berhasil dimuat.", $transaction);
        } catch (Exception $e) {
            $rawCode = $e->getCode();
            
            // Validasi: Pastikan berupa angka dan berada di rentang HTTP Status Code yang valid (100-599)
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Memperbarui status pesanan (PATCH)
     * URL: /api/seller/transactions/status/([0-9]+)
     */
    public function updateStatus(int $id): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Akses khusus seller ditolak.", 403);
            }

            $status = $_POST['status'] ?? null;
            if (!$status) {
                throw new Exception("Parameter status wajib diisi.", 400);
            }

            $this->transaksiService->updateStatus($id, $status);

            $this->sendResponse(200, true, "Status pesanan berhasil diperbarui.");
        } catch (Exception $e) {
            $rawCode = $e->getCode();
            
            // Validasi: Pastikan berupa angka dan berada di rentang HTTP Status Code yang valid (100-599)
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Memasukkan/Memperbarui Nomor Resi (PATCH)
     * URL: /api/seller/transactions/resi/([0-9]+)
     */
    public function updateResi(int $id): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Akses khusus seller ditolak.", 403);
            }

            $no_resi = $_POST['no_resi'] ?? null;
            if (!$no_resi) {
                throw new Exception("Parameter no_resi wajib diisi.", 400);
            }

            $this->transaksiService->inputResi($id, $no_resi);

            $this->sendResponse(200, true, "Nomor resi berhasil disimpan dan status otomatis berubah menjadi Dikirim.");
        } catch (Exception $e) {
            $rawCode = $e->getCode();
            
            // Validasi: Pastikan berupa angka dan berada di rentang HTTP Status Code yang valid (100-599)
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Mendownload Invoice dalam bentuk PDF (GET)
     * URL: /api/customer/transactions/invoice/([0-9]+)
     */
    public function downloadInvoice(int $id): void
    {
        try {
            // 1. Autentikasi Customer
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses khusus customer ditolak.", 403);
            }

            $id_customer = (int)$decoded->id_customer;
            
            // 2. Ambil detail transaksi berserta item di dalamnya dari Service
            $transaksi = $this->transaksiService->getTransactionDetail($id, $id_customer);

            // 3. Susun kerangka HTML (Disarankan menggunakan file template view terpisah, tapi ini versi ringkasnya)
            $html = '
            <!DOCTYPE html>
            <html lang="id">
            <head>
                <style>
                    body { font-family: Helvetica, sans-serif; font-size: 12px; color: #333; }
                    .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 20px; }
                    .title { color: #1e3a8a; font-size: 24px; font-weight: bold; }
                    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                    th { background-color: #1e3a8a; color: #fff; padding: 8px; text-align: left; }
                    td { padding: 8px; border-bottom: 1px solid #ddd; }
                    .text-right { text-align: right; }
                    .totals { margin-top: 20px; width: 40%; float: right; }
                </style>
            </head>
            <body>
                <div class="header">
                    <span class="title">AMARA ECOMMERCE</span>
                    <div class="text-right">
                        <h2>INVOICE</h2>
                        <p>No: ' . htmlspecialchars($transaksi->invoice) . '</p>
                        <p>Tanggal: ' . htmlspecialchars($transaksi->tanggal) . '</p>
                    </div>
                </div>
                
                <p><strong>Status Pembayaran:</strong> ' . htmlspecialchars($transaksi->status) . '</p>
                <p><strong>Dikirim Kepada:</strong><br>' . htmlspecialchars($transaksi->items[0]->nama_customer) . '<br>' . htmlspecialchars($transaksi->items[0]->alamat) . '</p>
                
                <table>
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>';

            foreach ($transaksi->items as $item) {
                $hargaEfektif = $item->harga_diskon ?? $item->harga_asli;
                $subtotal = $hargaEfektif * $item->kuantitas;
                
                $html .= '
                        <tr>
                            <td>' . htmlspecialchars($item->nama_produk) . '</td>
                            <td class="text-right">Rp ' . number_format($hargaEfektif, 0, ',', '.') . '</td>
                            <td class="text-right">' . $item->kuantitas . '</td>
                            <td class="text-right">Rp ' . number_format($subtotal, 0, ',', '.') . '</td>
                        </tr>';
            }

            $html .= '
                    </tbody>
                </table>

                <div class="totals">
                    <table style="margin-top: 0;">
                        <tr>
                            <td><strong>Total Belanja:</strong></td>
                            <td class="text-right"><strong>Rp ' . number_format($transaksi->total_belanja, 0, ',', '.') . '</strong></td>
                        </tr>
                    </table>
                </div>
                
                <div style="clear:both;"></div>
                <p style="margin-top:50px; font-size:10px; color:#777; text-align:center;">Dokumen ini dihasilkan secara otomatis dan sah tanpa tanda tangan fisik.</p>
            </body>
            </html>';

            // 4. Inisialisasi Dompdf
            $dompdf = new \Dompdf\Dompdf();
            
            // Aktifkan opsi tingkat lanjut
            $options = $dompdf->getOptions();
            
            // (Opsional) Cukup sisakan ini jika kamu menggunakan URL gambar dari luar (misal: https://...) di dalam PDF
            $options->set('isRemoteEnabled', true); 
            
            $dompdf->setOptions($options);

            // MASUKKAN VARIABEL HTML KE DALAM DOMPDF (Tambahkan baris ini!)
            $dompdf->loadHtml($html);
            
            // Set ukuran kertas dan orientasi
            $dompdf->setPaper('A4', 'portrait');
            
            // Render HTML menjadi file PDF di memory
            $dompdf->render();

            // 5. Output ke browser (Attachment = true berarti browser akan memicu pop-up Download)
            $filename = "Invoice_" . $transaksi->invoice . ".pdf";
            $dompdf->stream($filename, ["Attachment" => true]);
            
            // Hentikan eksekusi script agar tidak ada karakter tak diundang yang merusak format PDF
            exit;
            
        } catch (Exception $e) {
            $rawCode = $e->getCode();
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Mendownload Label Pengiriman / Packing Slip untuk Seller (GET)
     * URL: /api/seller/transactions/packingslip/([0-9]+)
     */
    public function downloadPackingSlip(int $id): void
    {
        try {
            // 1. Autentikasi Khusus Seller
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Akses khusus seller ditolak.", 403);
            }

            // 2. Ambil detail transaksi (Tanpa mempassing ID Customer karena ini akses Seller)
            $transaksi = $this->transaksiService->getTransactionDetail($id);

            // 3. Susun HTML dengan desain yang dioptimalkan untuk Label Paket (Lebih ringkas & fokus ke alamat)
            $html = '
            <!DOCTYPE html>
            <html lang="id">
            <head>
                <style>
                    body { font-family: Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; padding: 0; }
                    .label-box { border: 2px dashed #000; padding: 15px; width: 100%; box-sizing: border-box; }
                    .header { border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 12px; }
                    .brand { font-size: 18px; font-weight: bold; letter-spacing: 1px; }
                    .info-table { width: 100%; margin-bottom: 15px; }
                    .info-table td { vertical-align: top; padding: 3px 0; }
                    .address-box { background-color: #f3f4f6; border: 1px solid #ccd1d9; padding: 10px; font-size: 13px; margin-top: 5px; }
                    .items-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                    .items-table th { background-color: #000; color: #fff; padding: 6px; text-align: left; }
                    .items-table td { padding: 6px; border: 1px solid #000; }
                    .text-right { text-align: right; }
                    .footer-note { margin-top: 15px; text-align: center; font-style: italic; font-size: 9px; }
                </style>
            </head>
            <body>
                <div class="label-box">
                    <div class="header">
                        <table style="width: 100%;">
                            <tr>
                                <td class="brand">AMARA ECOMMERCE - LABEL PENGIRIMAN</td>
                                <td class="text-right" style="font-size: 12px;"><strong>' . htmlspecialchars($transaksi->invoice) . '</strong></td>
                            </tr>
                        </table>
                    </div>

                    <table class="info-table">
                        <tr>
                            <td style="width: 15%;"><strong>Tanggal Trx</strong></td>
                            <td style="width: 2%;">:</td>
                            <td>' . htmlspecialchars($transaksi->tanggal) . '</td>
                        </tr>
                        <tr>
                            <td><strong>No. Resi</strong></td>
                            <td>:</td>
                            <td><strong>' . htmlspecialchars($transaksi->no_resi ?? 'BELUM INPUT RESI') . '</strong></td>
                        </tr>
                        <tr>
                            <td><strong>Penerima</strong></td>
                            <td>:</td>
                            <td><strong>' . htmlspecialchars($transaksi->items[0]->nama_customer ?? '-') . '</strong></td>
                        </tr>
                        <tr>
                            <td><strong>Alamat Tujuan</strong></td>
                            <td>:</td>
                            <td>
                                <div class="address-box">
                                    ' . nl2br(htmlspecialchars($transaksi->items[0]->alamat ?? '-')) . '
                                </div>
                            </td>
                        </tr>
                    </table>

                    <div style="font-weight: bold; margin-top: 10px;">DAFTAR BARANG (TOTAL: ' . count($transaksi->items) . ' ITEM)</div>
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th style="width: 70%;">Nama Produk</th>
                                <th style="width: 15%; text-align: center;">Qty</th>
                                <th style="width: 15%; text-align: center;">Kategori</th>
                            </tr>
                        </thead>
                        <tbody>';

            foreach ($transaksi->items as $item) {
                $html .= '
                            <tr>
                                <td>' . htmlspecialchars($item->nama_produk) . '</td>
                                <td style="text-align: center;"><strong>' . $item->kuantitas . '</strong></td>
                                <td style="text-align: center;">' . htmlspecialchars($item->kategori) . '</td>
                            </tr>';
            }

            $html .= '
                        </tbody>
                    </table>

                    <div class="footer-note">
                        <p>Petunjuk Seller: Silakan lipat atau potong kertas ini di area garis putus-putus, lalu tempelkan dengan jelas pada permukaan paket belanjaan.</p>
                    </div>
                </div>
            </body>
            </html>';

            // 4. Inisialisasi Dompdf
            $dompdf = new \Dompdf\Dompdf();
            
            // Aktifkan opsi tingkat lanjut
            $options = $dompdf->getOptions();
            
            // (Opsional) Cukup sisakan ini jika kamu menggunakan URL gambar dari luar (misal: https://...) di dalam PDF
            $options->set('isRemoteEnabled', true); 
            
            $dompdf->setOptions($options);

            $dompdf->loadHtml($html);
            
            // Set ukuran kertas (Biasanya label pengiriman menggunakan ukuran A6 atau setengah A4)
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // 5. Pemicu Pop-up Berkas Download
            $filename = "PackingSlip_" . $transaksi->invoice . ".pdf";
            $dompdf->stream($filename, ["Attachment" => true]);
            exit;

        } catch (Exception $e) {
            $rawCode = $e->getCode();
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }
}