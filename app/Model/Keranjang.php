<?php

namespace App\Model;

class Keranjang
{
    public ?int $id_keranjang = null; // PK: SMALLINT
    public ?int $total_belanja = null; // INT
    public ?int $id_customer = null;  // FK: SMALLINT

    /**
     * Properti tambahan (bukan kolom tabel langsung)
     * untuk menampung klaster objek ProdukDiKeranjang
     */
    public ?array $items = null; 

    public function __construct(
        ?int $id_keranjang = null,
        ?int $total_belanja = 0,
        ?int $id_customer = null,
        ?array $items = []
    ) {
        $this->id_keranjang = $id_keranjang;
        $this->total_belanja = $total_belanja;
        $this->id_customer = $id_customer;
        $this->items = $items;
    }
}