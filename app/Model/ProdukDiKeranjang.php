<?php

namespace App\Model;

class ProdukDiKeranjang
{
    public ?int $id_produk_di_keranjang = null; // PK: INT
    public ?int $kuantitas = null;              // SMALLINT
    public ?bool $checkout = null;              // BOOLEAN
    public ?int $id_produk = null;              // FK: SMALLINT
    public ?int $id_keranjang = null;           // FK: SMALLINT

    /**
     * Properti tambahan untuk menampung relasi objek detail data produk
     */
    public ?Produk $produk = null;

    public function __construct(
        ?int $id_produk_di_keranjang = null,
        ?int $kuantitas = null,
        ?bool $checkout = false,
        ?int $id_produk = null,
        ?int $id_keranjang = null,
        ?Produk $produk = null
    ) {
        $this->id_produk_di_keranjang = $id_produk_di_keranjang;
        $this->kuantitas = $kuantitas;
        // Pastikan dikonversi ke boolean di level PHP
        $this->checkout = (bool)$checkout; 
        $this->id_produk = $id_produk;
        $this->id_keranjang = $id_keranjang;
        $this->produk = $produk;
    }
}