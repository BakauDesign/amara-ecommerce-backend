<?php

namespace App\Service;

use App\Model\Transaksi;
use App\Model\ProdukYangDibeli;
use App\Repository\TransaksiRepository;
use App\Repository\KeranjangRepository;
use App\Repository\ProdukRepository;
use App\Repository\UserCustomerRepository;
use Exception;

class TransaksiService
{
    private TransaksiRepository $transaksiRepository;
    private KeranjangRepository $keranjangRepository;
    private ProdukRepository $produkRepository;
    private UserCustomerRepository $userCustomerRepository;

    public function __construct(
        TransaksiRepository $transaksiRepository,
        KeranjangRepository $keranjangRepository,
        ProdukRepository $produkRepository,
        UserCustomerRepository $userCustomerRepository
    ) {
        $this->transaksiRepository = $transaksiRepository;
        $this->keranjangRepository = $keranjangRepository;
        $this->produkRepository = $produkRepository;
        $this->userCustomerRepository = $userCustomerRepository;
    }

    /**
     * 1. Mengeksekusi Checkout (Mengubah isi keranjang menjadi Transaksi)
     */
    public function checkout(int $id_customer): array
    {
        // 1. Ambil data keranjang dan daftar barang yang di-checkout (dicentang)
        $keranjang = $this->keranjangRepository->findByCustomerId($id_customer);
        if ($keranjang === null) {
            throw new Exception("Keranjang belanja tidak ditemukan.", 404);
        }

        $checkoutItems = $this->keranjangRepository->getCheckoutItems($keranjang->id_keranjang);
        if (empty($checkoutItems)) {
            throw new Exception("Tidak ada produk yang dipilih untuk di-checkout.", 400);
        }

        // 2. Ambil data profil customer untuk di-snapshot (Nama dan Alamat)
        $customer = $this->userCustomerRepository->findById($id_customer);
        if ($customer === null || empty($customer->alamat)) {
            throw new Exception("Profil tidak lengkap. Harap lengkapi alamat pengiriman Anda terlebih dahulu di menu Profil.", 400);
        }

        $connection = $this->transaksiRepository->getConnection();
        
        try {
            // ====================================================================
            // MULAI DATABASE TRANSACTION (Kunci keamanan data)
            // ====================================================================
            $connection->beginTransaction();

            // 3. Hitung ulang total harga secara real-time demi keamanan
            $totalBelanjaValidasi = 0;
            foreach ($checkoutItems as $item) {
                $hargaEfektif = $item->produk->harga_diskon ?? $item->produk->harga_asli;
                $totalBelanjaValidasi += ($hargaEfektif * $item->kuantitas);
            }

            // 4. Generate Nomor Invoice (Contoh: INV-20260521-1245)
            $invoice = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);

            // 5. Simpan Header Transaksi
            $transaksiBaru = new Transaksi(
                invoice: $invoice,
                total_belanja: $totalBelanjaValidasi,
                status: 'Menunggu Konfirmasi',
                tanggal: date('Y-m-d'),
                id_customer: $id_customer
            );
            $id_transaksi_baru = $this->transaksiRepository->create($transaksiBaru);

            // 6. Loop proses Snapshot Data, Potong Stok, dan Hapus Keranjang
            foreach ($checkoutItems as $item) {
                // a. Verifikasi Stok Ulang (Mencegah Race Condition/Barang keburu habis)
                $produkRealTime = $this->produkRepository->findById($item->id_produk);
                if ($produkRealTime->stok < $item->kuantitas) {
                    throw new Exception("Mohon maaf, stok untuk produk '{$produkRealTime->nama_produk}' tidak mencukupi (Sisa: {$produkRealTime->stok}).");
                }

                // b. Simpan Snapshot Produk Yang Dibeli
                $snapshot = new ProdukYangDibeli(
                    nama_customer: $customer->nama_lengkap,
                    alamat: $customer->alamat,
                    nama_produk: $produkRealTime->nama_produk,
                    kuantitas: $item->kuantitas,
                    kategori: $produkRealTime->kategori,
                    stok: $produkRealTime->stok, // Stok pada saat dibeli
                    deskripsi: $produkRealTime->deskripsi,
                    url_cover: $produkRealTime->url_cover,
                    url_panduan_ukuran: $produkRealTime->url_panduan_ukuran,
                    harga_asli: $produkRealTime->harga_asli,
                    diskon: $produkRealTime->diskon,
                    harga_diskon: $produkRealTime->harga_diskon,
                    id_transaksi: $id_transaksi_baru
                );
                $this->transaksiRepository->insertSnapshotItem($snapshot);

                // c. Potong Stok Produk Utama
                $produkRealTime->stok -= $item->kuantitas;
                $this->produkRepository->update($produkRealTime);

                // d. Hapus Barang dari Keranjang
                $this->keranjangRepository->deleteItem($item->id_produk_di_keranjang);
            }

            // 7. Reset total harga keranjang (karena barangnya sudah hilang)
            $this->keranjangRepository->updateTotalBelanja($keranjang->id_keranjang);

            // ====================================================================
            // COMMIT TRANSACTION (Simpan permanen ke database)
            // ====================================================================
            $connection->commit();

            return [
                'id_transaksi' => $id_transaksi_baru,
                'invoice' => $invoice,
                'total_belanja' => $totalBelanjaValidasi
            ];

        } catch (Exception $e) {
            // ====================================================================
            // ROLLBACK TRANSACTION (Batalkan semua perubahan jika terjadi error)
            // ====================================================================
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            // Lempar kembali errornya agar ditangkap oleh Controller
            throw $e;
        }
    }

    /**
     * 2. Mendapatkan detail lengkap transaksi berserta daftar barangnya
     */
    public function getTransactionDetail(int $id_transaksi, ?int $id_customer = null): Transaksi
    {
        $transaksi = $this->transaksiRepository->findById($id_transaksi);

        if ($transaksi === null) {
            throw new Exception("Transaksi tidak ditemukan.", 404);
        }

        // Jika request dari Customer (ada $id_customer), pastikan itu transaksi miliknya
        if ($id_customer !== null && $transaksi->id_customer !== $id_customer) {
            throw new Exception("Forbidden: Anda tidak berhak mengakses transaksi ini.", 403);
        }

        // Injeksi daftar barang yang dibeli ke dalam objek transaksi
        $items = $this->transaksiRepository->findItemsByTransaksiId($id_transaksi);
        $transaksi->items = $items;

        return $transaksi;
    }

    /**
     * 3. Mendapatkan daftar riwayat transaksi milik 1 Customer
     */
    public function getCustomerTransactions(int $id_customer): array
    {
        $transaksis = $this->transaksiRepository->findByCustomerId($id_customer);
        
        // Looping untuk menyuntikkan item di masing-masing transaksi (untuk thumbnail gambar)
        foreach ($transaksis as $trx) {
            $trx->items = $this->transaksiRepository->findItemsByTransaksiId($trx->id_transaksi);
        }

        return $transaksis;
    }

    /**
     * 4. Mendapatkan seluruh transaksi masuk beserta 1 produk preview (Untuk Dashboard Seller)
     */
    public function getAllTransactions(): array
    {
        $transaksis = $this->transaksiRepository->findAll();
        
        // Looping untuk menyuntikkan 1 produk utama sebagai thumbnail
        foreach ($transaksis as $trx) {
            $mainItem = $this->transaksiRepository->findMainItemByTransaksiId($trx->id_transaksi);
            
            if ($mainItem !== null) {
                // Bungkus dalam array agar format JSON konsisten dengan endpoint detail
                $trx->items = [$mainItem];
            } else {
                $trx->items = [];
            }
        }

        return $transaksis;
    }

    /**
     * 5. Seller memperbarui status pesanan (Misal: Diproses)
     */
    public function updateStatus(int $id_transaksi, string $status): void
    {
        $validStatuses = ['Menunggu Konfirmasi', 'Menunggu Pembayaran', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
        
        if (!in_array($status, $validStatuses)) {
            throw new Exception("Status transaksi tidak valid.");
        }

        $this->transaksiRepository->updateStatus($id_transaksi, $status);
    }

    /**
     * 6. Seller memasukkan/memperbarui Nomor Resi Pengiriman
     */
    public function inputResi(int $id_transaksi, string $no_resi): void
    {
        if (empty(trim($no_resi))) {
            throw new Exception("Nomor resi tidak boleh kosong.");
        }

        $this->transaksiRepository->updateResi($id_transaksi, $no_resi);
    }

    /**
     * 7. Mendapatkan data statistik gabungan untuk Dasbor Seller
     */
    public function getSellerDashboardStats(): array
    {
        // Ambil bulan dan tahun berjalan
        $month = (int)date('m');
        $year = (int)date('Y');

        // 1. Kalkulasi Pendapatan Bulan Ini
        $revenue = $this->transaksiRepository->getMonthlyRevenue($month, $year);

        // 2. Ambil Jumlah Pesanan Berdasarkan Status
        $statusCounts = $this->transaksiRepository->countOrdersByStatus();

        // 3. Ambil Total Produk Aktif (Via ProdukRepository)
        $totalProducts = $this->produkRepository->countTotalProducts();

        // Pemetaan nama bulan ke Bahasa Indonesia
        $namaBulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return [
            'pendapatan_bulan_ini' => $revenue,
            'periode'              => $namaBulan[$month] . ' ' . $year,
            'pesanan' => [
                // Pemetaan langsung ke struktur UI Dashboard kamu
                'menunggu_verifikasi' => $statusCounts['Menunggu Konfirmasi'] ?? 0,
                'menunggu_pembayaran' => $statusCounts['Menunggu Pembayaran'] ?? 0,
                'menunggu_dikirim'    => $statusCounts['Diproses'] ?? 0,
                'sedang_dikirim'      => $statusCounts['Dikirim'] ?? 0, // Mengganti typo double desain
                'selesai'            => $statusCounts['Selesai'] ?? 0,
                'dibatalkan'          => $statusCounts['Dibatalkan'] ?? 0,
            ],
            'total_produk_aktif' => $totalProducts
        ];
    }

    /**
     * Mendapatkan data analitik pendapatan tahunan terstruktur untuk Chart Frontend
     */
    public function getRevenueChartStats(): array
    {
        $currentYear = (int)date('Y');
        
        // 1. Ambil data mentah dari repository (format: [bulan => total])
        $rawRevenue = $this->transaksiRepository->getYearlyRevenueChartData($currentYear);

        // 2. Siapkan struktur dasar 12 bulan (Jan - Des)
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $datasetData = [];

        // 3. Mapping data transaksi ke dalam susunan 12 bulan
        for ($m = 1; $m <= 12; $m++) {
            $datasetData[] = $rawRevenue[$m] ?? 0;
        }

        // 4. Hitung ambang batas minimum dan maksimum untuk skala sumbu Y chart
        $minVal = count($datasetData) > 0 ? min($datasetData) : 0;
        $maxVal = count($datasetData) > 0 ? max($datasetData) : 0;

        // Berikan padding visual sedikit pada nilai maksimum agar grafik tidak menyentuh atap chart canvas
        $suggestedMax = $maxVal > 0 ? (int)($maxVal * 1.1) : 1000000; 

        return [
            'labels' => $labels,
            'datasets' => [
                'label' => "Pendapatan Tahun Ini ({$currentYear})",
                'data'  => $datasetData
            ],
            'min' => $minVal,
            'max' => $suggestedMax
        ];
    }
}