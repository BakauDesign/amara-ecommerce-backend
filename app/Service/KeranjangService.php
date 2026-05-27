<?php

namespace App\Service;

use App\Model\Keranjang;
use App\Repository\KeranjangRepository;
use App\Repository\ProdukRepository;
use Exception;

class KeranjangService
{
    private KeranjangRepository $keranjangRepository;
    private ProdukRepository $produkRepository;

    public function __construct(
        KeranjangRepository $keranjangRepository,
        ProdukRepository $produkRepository
    ) {
        $this->keranjangRepository = $keranjangRepository;
        $this->produkRepository = $produkRepository;
    }

    /**
     * Helper Internal: Mendapatkan atau membuat keranjang secara otomatis (Lazy Creation)
     */
    private function getOrCreateCart(int $id_customer): Keranjang
    {
        $keranjang = $this->keranjangRepository->findByCustomerId($id_customer);
        
        // Jika belum punya keranjang, buat baru di database saat ini juga
        if ($keranjang === null) {
            $keranjang = $this->keranjangRepository->create($id_customer);
        }
        
        return $keranjang;
    }

    /**
     * Mendapatkan seluruh isi keranjang belanja milik customer
     */
    public function getCart(int $id_customer): Keranjang
    {
        // Pastikan keranjang eksis/dibuat terlebih dahulu
        $this->getOrCreateCart($id_customer);

        // Ambil data lengkap beserta JOIN item produk di dalamnya
        return $this->keranjangRepository->findByCustomerIdWithItems($id_customer);
    }

    /**
     * Khusus mendapatkan daftar item yang dicentang untuk halaman form Checkout
     */
    public function getCheckoutFormDetails(int $id_customer): array
    {
        $keranjang = $this->getOrCreateCart($id_customer);
        
        $checkoutItems = $this->keranjangRepository->getCheckoutItems($keranjang->id_keranjang);
        
        return [
            'id_keranjang'  => $keranjang->id_keranjang,
            'total_belanja' => $keranjang->total_belanja,
            'items'         => $checkoutItems
        ];
    }

    /**
     * Memasukkan produk ke dalam keranjang
     */
    public function addToCart(int $id_customer, int $id_produk, int $kuantitas, ?bool $checkout = null): void
    {
        if ($kuantitas <= 0) {
            throw new Exception("Kuantitas minimal adalah 1 item.");
        }

        $produk = $this->produkRepository->findById($id_produk);
        if ($produk === null) {
            throw new Exception("Produk tidak ditemukan.", 404);
        }

        $keranjang = $this->getOrCreateCart($id_customer);
        $existingItem = $this->keranjangRepository->findItemByCartAndProduct($keranjang->id_keranjang, $id_produk);

        if ($existingItem !== null) {
            $newKuantitas = (int)$existingItem['kuantitas'] + $kuantitas;
            
            if ($newKuantitas > $produk->stok) {
                throw new Exception("Gagal menambahkan. Total kuantitas di keranjang melebihi stok yang tersedia.");
            }

            // REVISI: Teruskan parameter checkout
            $this->keranjangRepository->updateItemKuantitas((int)$existingItem['id_produk_di_keranjang'], $newKuantitas, $checkout);
        } else {
            if ($kuantitas > $produk->stok) {
                throw new Exception("Kuantitas melebihi stok yang tersedia.");
            }

            // REVISI: Teruskan parameter checkout
            $this->keranjangRepository->addItem($keranjang->id_keranjang, $id_produk, $kuantitas, $checkout);
        }

        $this->keranjangRepository->updateTotalBelanja($keranjang->id_keranjang);
    }

    /**
     * Mengubah kuantitas item secara langsung
     */
    public function updateQuantity(int $id_customer, int $id_produk_di_keranjang, int $kuantitas, ?bool $checkout = null): void
    {
        if ($kuantitas <= 0) {
            throw new Exception("Kuantitas tidak boleh kurang dari 1. Silakan hapus item jika ingin membatalkan.");
        }

        $keranjang = $this->getOrCreateCart($id_customer);

        // REVISI: Teruskan parameter checkout
        $this->keranjangRepository->updateItemKuantitas($id_produk_di_keranjang, $kuantitas, $checkout);

        $this->keranjangRepository->updateTotalBelanja($keranjang->id_keranjang);
    }

    /**
     * Mengubah status centang produk (Checkbox toggle di UI Keranjang)
     */
    public function toggleCheckoutStatus(int $id_customer, int $id_produk_di_keranjang, bool $status): void
    {
        $keranjang = $this->getOrCreateCart($id_customer);

        // Ubah status BOOLEAN item junction
        $this->keranjangRepository->updateItemCheckoutStatus($id_produk_di_keranjang, $status);

        // Sinkronisasi ulang total belanja hanya untuk item-item yang bernilai TRUE
        $this->keranjangRepository->updateTotalBelanja($keranjang->id_keranjang);
    }

    /**
     * Menghapus item dari daftar keranjang
     */
    public function removeItem(int $id_customer, int $id_produk_di_keranjang): void
    {
        $keranjang = $this->getOrCreateCart($id_customer);

        // Hapus item dari database
        $this->keranjangRepository->deleteItem($id_produk_di_keranjang);

        // Hitung ulang total belanjaan
        $this->keranjangRepository->updateTotalBelanja($keranjang->id_keranjang);
    }
}