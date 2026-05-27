<?php

namespace App\Model;

class Transaksi
{
    public ?int $id_transaksi = null;
    public ?string $invoice = null;
    public ?string $no_resi = null;
    public ?int $total_belanja = null;
    public ?string $status = null;
    public ?string $tanggal = null; // Menggunakan string untuk kemudahan format DATE (YYYY-MM-DD)
    public ?int $id_customer = null;

    /**
     * Properti tambahan untuk menampung daftar produk yang dibeli
     * (Relasi 1-to-Many ke model ProdukYangDibeli)
     */
    public ?array $items = null;

    public function __construct(
        ?int $id_transaksi = null,
        ?string $invoice = null,
        ?string $no_resi = null,
        ?int $total_belanja = null,
        ?string $status = null,
        ?string $tanggal = null,
        ?int $id_customer = null,
        ?array $items = []
    ) {
        $this->id_transaksi = $id_transaksi;
        $this->invoice = $invoice;
        $this->no_resi = $no_resi;
        $this->total_belanja = $total_belanja;
        $this->status = $status;
        $this->tanggal = $tanggal;
        $this->id_customer = $id_customer;
        $this->items = $items;
    }
}