<?php

namespace App\Model;

class Produk
{
    public ?int $id_produk = null;            // PK: SMALLINT AUTO_INCREMENT
    public ?string $nama_produk = null;       // VARCHAR(100) NOT NULL
    public ?string $slug = null;              // VARCHAR(150) NOT NULL UNIQUE (Altered)
    public ?string $kategori = null;          // VARCHAR(10) NOT NULL
    public ?int $stok = null;                 // SMALLINT NOT NULL
    public ?string $deskripsi = null;         // TEXT NOT NULL
    public ?string $url_cover = null;         // TEXT NOT NULL
    public ?string $url_panduan_ukuran = null; // TEXT DEFAULT NULL
    public ?int $harga_asli = null;           // INT NOT NULL
    public ?int $diskon = null;               // SMALLINT DEFAULT NULL
    public ?int $harga_diskon = null;         // INT DEFAULT NULL

    public ?array $galeri = null;

    /**
     * Constructor opsional dengan parameter nullable untuk fleksibilitas manipulasi objek
     */
    public function __construct(
        ?int $id_produk = null,
        ?string $nama_produk = null,
        ?string $slug = null,
        ?string $kategori = null,
        ?int $stok = null,
        ?string $deskripsi = null,
        ?string $url_cover = null,
        ?string $url_panduan_ukuran = null,
        ?int $harga_asli = null,
        ?int $diskon = null,
        ?int $harga_diskon = null,
        ?array $galeri = null
    ) {
        $this->id_produk = $id_produk;
        $this->nama_produk = $nama_produk;
        $this->slug = $slug;
        $this->kategori = $kategori;
        $this->stok = $stok;
        $this->deskripsi = $deskripsi;
        $this->url_cover = $url_cover;
        $this->url_panduan_ukuran = $url_panduan_ukuran;
        $this->harga_asli = $harga_asli;
        $this->diskon = $diskon;
        $this->harga_diskon = $harga_diskon;
        $this->galeri = $galeri;
    }
}