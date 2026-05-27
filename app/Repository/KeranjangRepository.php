<?php

namespace App\Repository;

use App\Model\Keranjang;
use App\Model\ProdukDiKeranjang;
use App\Model\Produk;
use PDO;

class KeranjangRepository
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Mencari keranjang berdasarkan ID Customer (Tanpa JOIN Item)
     */
    public function findByCustomerId(int $id_customer): ?Keranjang
    {
        $statement = $this->connection->prepare(
            "SELECT id_keranjang, total_belanja, id_customer FROM keranjang WHERE id_customer = ?"
        );
        $statement->execute([$id_customer]);

        try {
            if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                return new Keranjang(
                    id_keranjang: (int)$row['id_keranjang'],
                    total_belanja: (int)$row['total_belanja'],
                    id_customer: (int)$row['id_customer']
                );
            }
            return null;
        } finally {
            $statement->closeCursor();
        }
    }

    /**
     * Membuat keranjang baru (Lazy Creation)
     */
    public function create(int $id_customer): Keranjang
    {
        $statement = $this->connection->prepare(
            "INSERT INTO keranjang (total_belanja, id_customer) VALUES (0, ?)"
        );
        $statement->execute([$id_customer]);

        $id_keranjang = (int)$this->connection->lastInsertId();

        return new Keranjang(
            id_keranjang: $id_keranjang,
            total_belanja: 0,
            id_customer: $id_customer,
            items: []
        );
    }

    /**
     * Mengambil struktur isi keranjang dengan kolom esensial yang dibatasi (Optimasi Bandwidth)
     */
    public function findByCustomerIdWithItems(int $id_customer): ?Keranjang
    {
        // 1. Ambil data keranjang utama
        $keranjang = $this->findByCustomerId($id_customer);
        if ($keranjang === null) {
            return null;
        }

        // 2. Query JOIN disederhanakan hanya mengambil kolom-kolom yang kamu minta
        $query = "SELECT pk.id_produk_di_keranjang, pk.kuantitas, pk.checkout, pk.id_produk, pk.id_keranjang,
                         p.nama_produk, p.stok, p.url_cover, p.harga_asli, p.diskon, p.harga_diskon
                  FROM produk_di_keranjang pk
                  JOIN produk p ON pk.id_produk = p.id_produk
                  WHERE pk.id_keranjang = ?";

        $statement = $this->connection->prepare($query);
        $statement->execute([$keranjang->id_keranjang]);

        $items = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            // Mapping objek Produk (Hanya kolom esensial, sisanya otomatis null)
            $produk = new Produk(
                id_produk: (int)$row['id_produk'],
                nama_produk: $row['nama_produk'],
                slug: null,
                kategori: null,
                stok: (int)$row['stok'],
                deskripsi: null,
                url_cover: $row['url_cover'],
                url_panduan_ukuran: null,
                harga_asli: (int)$row['harga_asli'],
                diskon: $row['diskon'] !== null ? (int)$row['diskon'] : null,
                harga_diskon: $row['harga_diskon'] !== null ? (int)$row['harga_diskon'] : null
            );

            // Mapping objek Junction item produk_di_keranjang
            $items[] = new ProdukDiKeranjang(
                id_produk_di_keranjang: (int)$row['id_produk_di_keranjang'],
                kuantitas: (int)$row['kuantitas'],
                checkout: (bool)$row['checkout'],
                id_produk: (int)$row['id_produk'],
                id_keranjang: (int)$row['id_keranjang'],
                produk: $produk
            );
        }
        $statement->closeCursor();

        $keranjang->items = $items;
        return $keranjang;
    }

    /**
     * Khusus mengambil item yang ditandai checkout = true (Untuk Halaman Checkout Form)
     */
    public function getCheckoutItems(int $id_keranjang): array
    {
        $query = "SELECT pk.id_produk_di_keranjang, pk.kuantitas, pk.checkout, pk.id_produk, pk.id_keranjang,
                         p.nama_produk, p.slug, p.url_cover, p.harga_asli, p.diskon, p.harga_diskon
                  FROM produk_di_keranjang pk
                  JOIN produk p ON pk.id_produk = p.id_produk
                  WHERE pk.id_keranjang = ? AND pk.checkout = TRUE";

        $statement = $this->connection->prepare($query);
        $statement->execute([$id_keranjang]);

        $items = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $produk = new Produk(
                id_produk: (int)$row['id_produk'],
                nama_produk: $row['nama_produk'],
                slug: $row['slug'],
                url_cover: $row['url_cover'],
                harga_asli: (int)$row['harga_asli'],
                diskon: $row['diskon'] !== null ? (int)$row['diskon'] : null,
                harga_diskon: $row['harga_diskon'] !== null ? (int)$row['harga_diskon'] : null
            );

            $items[] = new ProdukDiKeranjang(
                id_produk_di_keranjang: (int)$row['id_produk_di_keranjang'],
                kuantitas: (int)$row['kuantitas'],
                checkout: true,
                id_produk: (int)$row['id_produk'],
                id_keranjang: (int)$row['id_keranjang'],
                produk: $produk
            );
        }
        $statement->closeCursor();
        return $items;
    }

    /**
     * Sinkronisasi nominal total_belanja berdasarkan item yang dicheckout
     * Rumus: kuantitas * (harga_diskon ?? harga_asli)
     */
    public function updateTotalBelanja(int $id_keranjang): void
    {
        $query = "UPDATE keranjang k
                  SET k.total_belanja = COALESCE((
                      SELECT SUM(pk.kuantitas * COALESCE(p.harga_diskon, p.harga_asli))
                      FROM produk_di_keranjang pk
                      JOIN produk p ON pk.id_produk = p.id_produk
                      WHERE pk.id_keranjang = ? AND pk.checkout = TRUE
                  ), 0)
                  WHERE k.id_keranjang = ?";

        $statement = $this->connection->prepare($query);
        $statement->execute([$id_keranjang, $id_keranjang]);
        $statement->closeCursor();
    }

    /**
     * Menambahkan produk baru ke dalam keranjang belanja
     */
    public function addItem(int $id_keranjang, int $id_produk, int $kuantitas, ?bool $checkout = null): void
    {
        // Jika parameter dikirim, gunakan nilainya. Jika tidak, default 0 (FALSE)
        $checkoutValue = $checkout ? 1 : 0; 
        
        $statement = $this->connection->prepare(
            "INSERT INTO produk_di_keranjang (id_keranjang, id_produk, kuantitas, checkout) VALUES (?, ?, ?, ?)"
        );
        $statement->execute([$id_keranjang, $id_produk, $kuantitas, $checkoutValue]);
        $statement->closeCursor();
    }

    /**
     * Memperbarui kuantitas produk yang sudah ada di keranjang
     */
    public function updateItemKuantitas(int $id_produk_di_keranjang, int $kuantitas, ?bool $checkout = null): void
    {
        // Jika status checkout dikirim, update kedua kolom (Kuantitas & Checkout)
        if ($checkout !== null) {
            $statement = $this->connection->prepare(
                "UPDATE produk_di_keranjang SET kuantitas = ?, checkout = ? WHERE id_produk_di_keranjang = ?"
            );
            $statement->execute([$kuantitas, $checkout ? 1 : 0, $id_produk_di_keranjang]);
        } 
        // Jika status checkout tidak dikirim (null), cukup update kuantitasnya saja
        else {
            $statement = $this->connection->prepare(
                "UPDATE produk_di_keranjang SET kuantitas = ? WHERE id_produk_di_keranjang = ?"
            );
            $statement->execute([$kuantitas, $id_produk_di_keranjang]);
        }
        
        $statement->closeCursor();
    }

    /**
     * Mengubah status centang checkout produk di keranjang (Dinamis via Checkbox Frontend)
     */
    public function updateItemCheckoutStatus(int $id_produk_di_keranjang, bool $status): void
    {
        $statement = $this->connection->prepare(
            "UPDATE produk_di_keranjang SET checkout = ? WHERE id_produk_di_keranjang = ?"
        );
        $statement->execute([$status ? 1 : 0, $id_produk_di_keranjang]);
        $statement->closeCursor();
    }

    /**
     * Menghapus item dari keranjang belanja
     */
    public function deleteItem(int $id_produk_di_keranjang): void
    {
        $statement = $this->connection->prepare(
            "DELETE FROM produk_di_keranjang WHERE id_produk_di_keranjang = ?"
        );
        $statement->execute([$id_produk_di_keranjang]);
        $statement->closeCursor();
    }

    /**
     * Mencari baris item spesifik di keranjang untuk validasi duplikasi barang
     */
    public function findItemByCartAndProduct(int $id_keranjang, int $id_produk): ?array
    {
        $statement = $this->connection->prepare(
            "SELECT id_produk_di_keranjang, kuantitas FROM produk_di_keranjang WHERE id_keranjang = ? AND id_produk = ?"
        );
        $statement->execute([$id_keranjang, $id_produk]);

        try {
            if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                return $row;
            }
            return null;
        } finally {
            $statement->closeCursor();
        }
    }
}