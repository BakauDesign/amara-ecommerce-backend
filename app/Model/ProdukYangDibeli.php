<?php

namespace App\Model;

class ProdukYangDibeli
{
    public ?int $id_produk_yang_dibeli = null;
    public ?string $nama_customer = null;
    public ?string $alamat = null;
    public ?string $nama_produk = null;
    public ?int $kuantitas = null; // Hasil penambahan ALTER TABLE
    public ?string $kategori = null;
    public ?int $stok = null;
    public ?string $deskripsi = null;
    public ?string $url_cover = null;
    public ?string $url_panduan_ukuran = null;
    public ?int $harga_asli = null;
    public ?int $diskon = null;
    public ?int $harga_diskon = null;
    public ?int $id_transaksi = null;

    public function __construct(
        ?int $id_produk_yang_dibeli = null,
        ?string $nama_customer = null,
        ?string $alamat = null,
        ?string $nama_produk = null,
        ?int $kuantitas = null,
        ?string $kategori = null,
        ?int $stok = null,
        ?string $deskripsi = null,
        ?string $url_cover = null,
        ?string $url_panduan_ukuran = null,
        ?int $harga_asli = null,
        ?int $diskon = null,
        ?int $harga_diskon = null,
        ?int $id_transaksi = null
    ) {
        $this->id_produk_yang_dibeli = $id_produk_yang_dibeli;
        $this->nama_customer = $nama_customer;
        $this->alamat = $alamat;
        $this->nama_produk = $nama_produk;
        $this->kuantitas = $kuantitas;
        $this->kategori = $kategori;
        $this->stok = $stok;
        $this->deskripsi = $deskripsi;
        $this->url_cover = $url_cover;
        $this->url_panduan_ukuran = $url_panduan_ukuran;
        $this->harga_asli = $harga_asli;
        $this->diskon = $diskon;
        $this->harga_diskon = $harga_diskon;
        $this->id_transaksi = $id_transaksi;
    }
}