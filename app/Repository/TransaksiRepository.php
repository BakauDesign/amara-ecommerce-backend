<?php

namespace App\Repository;

use App\Model\Transaksi;
use App\Model\ProdukYangDibeli;
use PDO;

class TransaksiRepository
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * 1. Membuat header transaksi baru saat Checkout
     * Mengembalikan ID transaksi yang baru saja digenerate oleh database
     */
    public function create(Transaksi $transaksi): int
    {
        $statement = $this->connection->prepare(
            "INSERT INTO transaksi (invoice, total_belanja, status, tanggal, id_customer) 
             VALUES (?, ?, ?, ?, ?)"
        );
        $statement->execute([
            $transaksi->invoice,
            $transaksi->total_belanja,
            $transaksi->status,
            $transaksi->tanggal,
            $transaksi->id_customer
        ]);

        return (int)$this->connection->lastInsertId();
    }

    /**
     * 2. Menyimpan snapshot produk yang dibeli ke tabel junction
     */
    public function insertSnapshotItem(ProdukYangDibeli $item): void
    {
        $statement = $this->connection->prepare(
            "INSERT INTO produk_yang_dibeli 
            (nama_customer, alamat, nama_produk, kuantitas, kategori, stok, deskripsi, url_cover, url_panduan_ukuran, harga_asli, diskon, harga_diskon, id_transaksi) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $statement->execute([
            $item->nama_customer,
            $item->alamat,
            $item->nama_produk,
            $item->kuantitas,
            $item->kategori,
            $item->stok,
            $item->deskripsi,
            $item->url_cover,
            $item->url_panduan_ukuran,
            $item->harga_asli,
            $item->diskon,
            $item->harga_diskon,
            $item->id_transaksi
        ]);
    }

    /**
     * 3. Mengambil daftar riwayat transaksi milik 1 Customer spesifik (Untuk menu "Pesanan Saya")
     */
    public function findByCustomerId(int $id_customer): array
    {
        $statement = $this->connection->prepare(
            "SELECT id_transaksi, invoice, no_resi, total_belanja, status, tanggal, id_customer 
             FROM transaksi WHERE id_customer = ? ORDER BY id_transaksi DESC"
        );
        $statement->execute([$id_customer]);

        $result = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $result[] = new Transaksi(
                id_transaksi: (int)$row['id_transaksi'],
                invoice: $row['invoice'],
                no_resi: $row['no_resi'],
                total_belanja: (int)$row['total_belanja'],
                status: $row['status'],
                tanggal: $row['tanggal'],
                id_customer: (int)$row['id_customer']
            );
        }
        $statement->closeCursor();
        return $result;
    }

    /**
     * 4. Mengambil SEMUA transaksi dari seluruh customer (Untuk Dashboard Seller)
     */
    public function findAll(): array
    {
        $statement = $this->connection->prepare(
            "SELECT id_transaksi, invoice, no_resi, total_belanja, status, tanggal, id_customer 
             FROM transaksi ORDER BY id_transaksi DESC"
        );
        $statement->execute();

        $result = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $result[] = new Transaksi(
                id_transaksi: (int)$row['id_transaksi'],
                invoice: $row['invoice'],
                no_resi: $row['no_resi'],
                total_belanja: (int)$row['total_belanja'],
                status: $row['status'],
                tanggal: $row['tanggal'],
                id_customer: (int)$row['id_customer']
            );
        }
        $statement->closeCursor();
        return $result;
    }

    /**
     * 5. Mengambil detail transaksi spesifik berdasarkan ID Transaksi
     */
    public function findById(int $id_transaksi): ?Transaksi
    {
        $statement = $this->connection->prepare(
            "SELECT id_transaksi, invoice, no_resi, total_belanja, status, tanggal, id_customer 
             FROM transaksi WHERE id_transaksi = ?"
        );
        $statement->execute([$id_transaksi]);

        try {
            if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                return new Transaksi(
                    id_transaksi: (int)$row['id_transaksi'],
                    invoice: $row['invoice'],
                    no_resi: $row['no_resi'],
                    total_belanja: (int)$row['total_belanja'],
                    status: $row['status'],
                    tanggal: $row['tanggal'],
                    id_customer: (int)$row['id_customer']
                );
            }
            return null;
        } finally {
            $statement->closeCursor();
        }
    }

    /**
     * 6. Mengambil daftar barang snapshot berdasarkan ID Transaksi
     */
    public function findItemsByTransaksiId(int $id_transaksi): array
    {
        $statement = $this->connection->prepare(
            "SELECT * FROM produk_yang_dibeli WHERE id_transaksi = ?"
        );
        $statement->execute([$id_transaksi]);

        $result = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $result[] = new ProdukYangDibeli(
                id_produk_yang_dibeli: (int)$row['id_produk_yang_dibeli'],
                nama_customer: $row['nama_customer'],
                alamat: $row['alamat'],
                nama_produk: $row['nama_produk'],
                kuantitas: (int)$row['kuantitas'],
                kategori: $row['kategori'],
                stok: (int)$row['stok'],
                deskripsi: $row['deskripsi'],
                url_cover: $row['url_cover'],
                url_panduan_ukuran: $row['url_panduan_ukuran'],
                harga_asli: (int)$row['harga_asli'],
                diskon: $row['diskon'] !== null ? (int)$row['diskon'] : null,
                harga_diskon: $row['harga_diskon'] !== null ? (int)$row['harga_diskon'] : null,
                id_transaksi: (int)$row['id_transaksi']
            );
        }
        $statement->closeCursor();
        return $result;
    }

    /**
     * 7. Memperbarui status pesanan (Akses: Seller & Otomatisasi Sistem)
     */
    public function updateStatus(int $id_transaksi, string $status): void
    {
        $statement = $this->connection->prepare(
            "UPDATE transaksi SET status = ? WHERE id_transaksi = ?"
        );
        $statement->execute([$status, $id_transaksi]);
    }

    /**
     * 8. Memasukkan atau memperbarui nomor resi pengiriman (Akses: Seller)
     */
    public function updateResi(int $id_transaksi, string $no_resi): void
    {
        $statement = $this->connection->prepare(
            "UPDATE transaksi SET no_resi = ?, status = 'Dikirim' WHERE id_transaksi = ?"
        );
        $statement->execute([$no_resi, $id_transaksi]);
    }

    /**
     * 9. Mengambil satu produk utama (item pertama) untuk preview dasbor (Optimasi Bandwidth)
     */
    public function findMainItemByTransaksiId(int $id_transaksi): ?ProdukYangDibeli
    {
        $statement = $this->connection->prepare(
            "SELECT * FROM produk_yang_dibeli WHERE id_transaksi = ? LIMIT 1"
        );
        $statement->execute([$id_transaksi]);

        try {
            if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                return new ProdukYangDibeli(
                    id_produk_yang_dibeli: (int)$row['id_produk_yang_dibeli'],
                    nama_customer: $row['nama_customer'],
                    alamat: $row['alamat'],
                    nama_produk: $row['nama_produk'],
                    kuantitas: (int)$row['kuantitas'],
                    kategori: $row['kategori'],
                    stok: (int)$row['stok'],
                    deskripsi: $row['deskripsi'],
                    url_cover: $row['url_cover'],
                    url_panduan_ukuran: $row['url_panduan_ukuran'],
                    harga_asli: (int)$row['harga_asli'],
                    diskon: $row['diskon'] !== null ? (int)$row['diskon'] : null,
                    harga_diskon: $row['harga_diskon'] !== null ? (int)$row['harga_diskon'] : null,
                    id_transaksi: (int)$row['id_transaksi']
                );
            }
            return null;
        } finally {
            $statement->closeCursor();
        }
    }

    /**
     * Menghitung total pendapatan bulan tertentu (Hanya dari pesanan 'Selesai')
     */
    public function getMonthlyRevenue(int $month, int $year): int
    {
        $statement = $this->connection->prepare(
            "SELECT SUM(total_belanja) as total FROM transaksi 
             WHERE status = 'Selesai' AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?"
        );
        $statement->execute([$month, $year]);
        
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();
        
        return (int)($row['total'] ?? 0);
    }

    /**
     * Menghitung jumlah pesanan dikelompokkan berdasarkan status
     */
    public function countOrdersByStatus(): array
    {
        $statement = $this->connection->prepare(
            "SELECT status, COUNT(id_transaksi) as total FROM transaksi GROUP BY status"
        );
        $statement->execute();
        
        $result = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $result[$row['status']] = (int)$row['total'];
        }
        $statement->closeCursor();
        
        return $result;
    }

    /**
     * Mengambil rekap pendapatan bulanan untuk tahun tertentu (Hanya status 'Selesai')
     */
    public function getYearlyRevenueChartData(int $year): array
    {
        $statement = $this->connection->prepare(
            "SELECT MONTH(tanggal) as bulan, SUM(total_belanja) as total 
             FROM transaksi 
             WHERE status = 'Selesai' AND YEAR(tanggal) = ? 
             GROUP BY MONTH(tanggal)"
        );
        $statement->execute([$year]);

        $result = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $result[(int)$row['bulan']] = (int)$row['total'];
        }
        $statement->closeCursor();

        return $result;
    }
    
    /**
     * Helper: Mengekspos object koneksi PDO untuk kebutuhan Database Transaction (Commit/Rollback) di layer Service
     */
    public function getConnection(): PDO
    {
        return $this->connection;
    }
}