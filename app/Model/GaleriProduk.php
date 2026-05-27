<?php

namespace App\Model;

class GaleriProduk
{
    public ?int $id_galeri_produk = null; // PK: INT AUTO_INCREMENT
    public ?string $url_gambar = null;    // TEXT NOT NULL
    public ?int $id_produk = null;        // FK: SMALLINT REFERENCES produk(id_produk)

    /**
     * Constructor opsional untuk mempermudah pemetaan data galeri
     */
    public function __construct(
        ?int $id_galeri_produk = null,
        ?string $url_gambar = null,
        ?int $id_produk = null
    ) {
        $this->id_galeri_produk = $id_galeri_produk;
        $this->url_gambar = $url_gambar;
        $this->id_produk = $id_produk;
    }
}