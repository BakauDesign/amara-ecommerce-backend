<?php

namespace App\Repository;

use App\Model\GaleriProduk;
use PDO;

class GaleriProdukRepository
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Mengambil semua gambar galeri berdasarkan ID Produk tertentu
     */
    public function findByProdukId(int $id_produk): array
    {
        $statement = $this->connection->prepare(
            "SELECT id_galeri_produk, url_gambar, id_produk FROM galeri_produk WHERE id_produk = ?"
        );
        $statement->execute([$id_produk]);

        $result = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $result[] = new GaleriProduk(
                id_galeri_produk: (int)$row['id_galeri_produk'],
                url_gambar: $row['url_gambar'],
                id_produk: (int)$row['id_produk']
            );
        }
        return $result;
    }

    /**
     * Menyimpan foto galeri baru
     */
    public function save(GaleriProduk $galeri): GaleriProduk
    {
        $statement = $this->connection->prepare(
            "INSERT INTO galeri_produk (url_gambar, id_produk) VALUES (?, ?)"
        );
        $statement->execute([
            $galeri->url_gambar,
            $galeri->id_produk
        ]);

        $galeri->id_galeri_produk = (int)$this->connection->lastInsertId();
        return $galeri;
    }

    /**
     * Menghapus satu foto spesifik di dalam galeri
     */
    public function delete(int $id_galeri_produk): bool
    {
        $statement = $this->connection->prepare("DELETE FROM galeri_produk WHERE id_galeri_produk = ?");
        return $statement->execute([$id_galeri_produk]);
    }
}