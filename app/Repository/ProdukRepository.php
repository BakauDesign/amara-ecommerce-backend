<?php

namespace App\Repository;

use App\Model\Produk;
use PDO;

class ProdukRepository
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Menghitung total seluruh produk yang terdaftar (Untuk Dasbor)
     */
    public function countTotalProducts(): int
    {
        $statement = $this->connection->prepare("SELECT COUNT(id_produk) as total FROM produk");
        $statement->execute();
        
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();
        
        return (int)($row['total'] ?? 0);
    }

    /**
     * Mengambil data produk dengan Filter Kategori, Pencarian Kata Kunci, & Urutan Harga
     */
    public function findAll(?string $kategori = null, ?string $sortBy = null, ?string $search = null): array
    {
        $query = "SELECT id_produk, nama_produk, slug, kategori, stok, deskripsi, url_cover, url_panduan_ukuran, harga_asli, diskon, harga_diskon 
                  FROM produk";
        
        $conditions = [];
        $params = [];

        // 1. Kondisi Filtering Kategori
        if ($kategori !== null && $kategori !== '') {
            $conditions[] = "kategori = ?";
            $params[] = $kategori;
        }

        // 2. Kondisi Pencarian (Mencari di Nama Produk ATAU Deskripsi)
        if ($search !== null && $search !== '') {
            $conditions[] = "(nama_produk LIKE ? OR deskripsi LIKE ?)";
            // Gunakan wildcard % untuk pencarian fleksibel
            $params[] = "%" . $search . "%";
            $params[] = "%" . $search . "%";
        }

        // Jika ada kondisi yang aktif, gabungkan dengan WHERE ... AND ...
        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        // 3. Kondisi Sorting Harga
        if ($sortBy === 'price_asc') {
            $query .= " ORDER BY COALESCE(harga_diskon, harga_asli) ASC";
        } elseif ($sortBy === 'price_desc') {
            $query .= " ORDER BY COALESCE(harga_diskon, harga_asli) DESC";
        } else {
            $query .= " ORDER BY id_produk DESC";
        }

        $statement = $this->connection->prepare($query);
        $statement->execute($params);

        $result = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $result[] = new Produk(
                id_produk: (int)$row['id_produk'],
                nama_produk: $row['nama_produk'],
                slug: $row['slug'],
                kategori: $row['kategori'],
                stok: (int)$row['stok'],
                deskripsi: $row['deskripsi'],
                url_cover: $row['url_cover'],
                url_panduan_ukuran: $row['url_panduan_ukuran'],
                harga_asli: (int)$row['harga_asli'],
                diskon: $row['diskon'] !== null ? (int)$row['diskon'] : null,
                harga_diskon: $row['harga_diskon'] !== null ? (int)$row['harga_diskon'] : null
            );
        }
        return $result;
    }

    /**
     * Mencari detail produk berdasarkan Slug (Sangat berguna untuk SEO URL di Frontend)
     */
    public function findBySlug(string $slug): ?Produk
    {
        $statement = $this->connection->prepare(
            "SELECT id_produk, nama_produk, slug, kategori, stok, deskripsi, url_cover, url_panduan_ukuran, harga_asli, diskon, harga_diskon 
             FROM produk WHERE slug = ?"
        );
        $statement->execute([$slug]);

        try {
            if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                return new Produk(
                    id_produk: (int)$row['id_produk'],
                    nama_produk: $row['nama_produk'],
                    slug: $row['slug'],
                    kategori: $row['kategori'],
                    stok: (int)$row['stok'],
                    deskripsi: $row['deskripsi'],
                    url_cover: $row['url_cover'],
                    url_panduan_ukuran: $row['url_panduan_ukuran'],
                    harga_asli: (int)$row['harga_asli'],
                    diskon: $row['diskon'] !== null ? (int)$row['diskon'] : null,
                    harga_diskon: $row['harga_diskon'] !== null ? (int)$row['harga_diskon'] : null
                );
            }
            return null;
        } finally {
            $statement->closeCursor();
        }
    }

    /**
     * Mencari produk berdasarkan ID
     */
    public function findById(int $id_produk): ?Produk
    {
        $statement = $this->connection->prepare(
            "SELECT id_produk, nama_produk, slug, kategori, stok, deskripsi, url_cover, url_panduan_ukuran, harga_asli, diskon, harga_diskon 
             FROM produk WHERE id_produk = ?"
        );
        $statement->execute([$id_produk]);

        try {
            if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                return new Produk(
                    id_produk: (int)$row['id_produk'],
                    nama_produk: $row['nama_produk'],
                    slug: $row['slug'],
                    kategori: $row['kategori'],
                    stok: (int)$row['stok'],
                    deskripsi: $row['deskripsi'],
                    url_cover: $row['url_cover'],
                    url_panduan_ukuran: $row['url_panduan_ukuran'],
                    harga_asli: (int)$row['harga_asli'],
                    diskon: $row['diskon'] !== null ? (int)$row['diskon'] : null,
                    harga_diskon: $row['harga_diskon'] !== null ? (int)$row['harga_diskon'] : null
                );
            }
            return null;
        } finally {
            $statement->closeCursor();
        }
    }

    /**
     * Menyimpan produk baru secara dinamis
     */
    public function save(Produk $produk): Produk
    {
        $fields = [];
        $placeholders = [];
        $params = [];

        $data = [
            'nama_produk'         => $produk->nama_produk,
            'slug'                => $produk->slug,
            'kategori'            => $produk->kategori,
            'stok'                => $produk->stok,
            'deskripsi'           => $produk->deskripsi,
            'url_cover'           => $produk->url_cover,
            'url_panduan_ukuran'  => $produk->url_panduan_ukuran,
            'harga_asli'          => $produk->harga_asli,
            'diskon'              => $produk->diskon,
            'harga_diskon'        => $produk->harga_diskon
        ];

        foreach ($data as $column => $value) {
            if ($value !== null) {
                $fields[] = $column;
                $placeholders[] = "?";
                $params[] = $value;
            }
        }

        $query = "INSERT INTO produk (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $statement = $this->connection->prepare($query);
        $statement->execute($params);

        $produk->id_produk = (int)$this->connection->lastInsertId();
        return $produk;
    }

    /**
     * Memperbarui data produk secara dinamis
     */
    public function update(Produk $produk): Produk
    {
        $fields = [];
        $params = [];

        $data = [
            'nama_produk'         => $produk->nama_produk,
            'slug'                => $produk->slug,
            'kategori'            => $produk->kategori,
            'stok'                => $produk->stok,
            'deskripsi'           => $produk->deskripsi,
            'url_cover'           => $produk->url_cover,
            'url_panduan_ukuran'  => $produk->url_panduan_ukuran,
            'harga_asli'          => $produk->harga_asli,
            'diskon'              => $produk->diskon,
            'harga_diskon'        => $produk->harga_diskon
        ];

        foreach ($data as $column => $value) {
            if ($value !== null) {
                $fields[] = "$column = ?";
                $params[] = $value;
            }
        }

        if (empty($fields)) {
            return $produk;
        }

        $query = "UPDATE produk SET " . implode(', ', $fields) . " WHERE id_produk = ?";
        $params[] = $produk->id_produk;

        $statement = $this->connection->prepare($query);
        $statement->execute($params);

        return $produk;
    }

    /**
     * Menghapus produk (Otomatis menghapus galeri terkait karena ON DELETE CASCADE)
     */
    public function delete(int $id_produk): bool
    {
        $statement = $this->connection->prepare("DELETE FROM produk WHERE id_produk = ?");
        return $statement->execute([$id_produk]);
    }
}