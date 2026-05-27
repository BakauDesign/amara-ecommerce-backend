<?php

namespace App\Controller;

use App\Service\ProdukService;
use App\Middleware\AuthMiddleware;
use Exception;

class ProdukController extends ParentController
{
    private ProdukService $produkService;

    public function __construct(ProdukService $produkService)
    {
        $this->produkService = $produkService;
    }

    /**
     * Endpoint: Menampilkan semua produk (GET - Publik)
     * URL Contoh: /api/products?search=kemeja&kategori=pria&sort=price_asc
     */
    public function index(): void
    {
        try {
            // Ambil seluruh query parameter dari $_GET
            $kategori = $_GET['kategori'] ?? null;
            $sortBy   = $_GET['sort'] ?? null;
            $search   = $_GET['search'] ?? null; // Parameter pencarian baru

            $products = $this->produkService->getAllProducts($kategori, $sortBy, $search);
            
            $this->sendResponse(200, true, "Katalog produk berhasil dimuat.", $products);
        } catch (Exception $e) {
            $this->sendResponse(500, false, "Gagal memuat katalog produk.");
        }
    }

    /**
     * Endpoint: Menampilkan detail produk berdasarkan Slug (GET - Publik)
     * URL: /api/produk/detail/([a-zA-Z0-9-]+)
     */
    public function show(string $slug): void
    {
        try {
            $productDetail = $this->produkService->getProductDetail($slug);
            $this->sendResponse(200, true, "Detail produk berhasil dimuat.", $productDetail);
        } catch (Exception $e) {
            $code = $e->getCode() == 404 ? 404 : 500;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Tambah Produk Baru (POST - Khusus Seller)
     * URL: /api/seller/produk/create
     */
    public function create(): void
    {
        try {
            // 1. Proteksi Endpoint: Pastikan yang mengakses adalah Seller yang sah
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Hanya seller yang dapat menambah produk.", 403);
            }

            // 2. Ambil data formData teks via $_POST dan file gambar via $_FILES
            $request = [
                'nama_produk' => $_POST['nama_produk'] ?? null,
                'kategori'    => $_POST['kategori'] ?? null,
                'stok'        => isset($_POST['stok']) ? $_POST['stok'] : null,
                'deskripsi'   => $_POST['deskripsi'] ?? null,
                'harga_asli'  => $_POST['harga_asli'] ?? null,
                'diskon'      => $_POST['diskon'] ?? null,
            ];

            $coverFile = $_FILES['cover'] ?? null;
            if (!$coverFile) {
                throw new Exception("Gambar cover wajib diunggah.", 400);
            }

            $sizeGuideFile = $_FILES['size_guide'] ?? null;
            $galleryFiles = $_FILES['galeri'] ?? null;

            // 3. Eksekusi melalui Service
            $product = $this->produkService->createProduct($request, $coverFile, $sizeGuideFile, $galleryFiles);

            $this->sendResponse(201, true, "Produk berhasil ditambahkan.", $product);
        } catch (Exception $e) {
            $code = $e->getCode() ?: 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Update Data Produk (POST - Khusus Seller)
     * URL: /api/seller/produk/update/([0-9]+)
     */
    public function update(int $id): void
    {
        try {
            // 1. Proteksi Endpoint
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Hanya seller yang dapat mengubah produk.", 403);
            }

            // 2. Ambil data update dari formData
            $request = [
                'nama_produk' => $_POST['nama_produk'] ?? null,
                'kategori'    => $_POST['kategori'] ?? null,
                'stok'        => isset($_POST['stok']) ? $_POST['stok'] : null,
                'deskripsi'   => $_POST['deskripsi'] ?? null,
                'harga_asli'  => $_POST['harga_asli'] ?? null,
                'diskon'      => $_POST['diskon'] ?? null,
            ];

            $coverFile = $_FILES['cover'] ?? null;
            $sizeGuideFile = $_FILES['size_guide'] ?? null;
            $galleryFiles = $_FILES['galeri'] ?? null;

            // 3. Eksekusi update melalui Service
            $updatedProduct = $this->produkService->updateProduct($id, $request, $coverFile, $sizeGuideFile, $galleryFiles);

            $this->sendResponse(200, true, "Produk berhasil diperbarui.", $updatedProduct);
        } catch (Exception $e) {
            $code = $e->getCode() ?: 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Hapus Produk (POST/DELETE - Khusus Seller)
     * URL: /api/seller/produk/delete/([0-9]+)
     */
    public function delete(int $id): void
    {
        try {
            // 1. Proteksi Endpoint
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Hanya seller yang dapat menghapus produk.", 403);
            }

            // 2. Eksekusi hapus produk
            $this->produkService->deleteProduct($id);

            $this->sendResponse(200, true, "Produk beserta seluruh galeri terkait berhasil dihapus.");
        } catch (Exception $e) {
            $code = $e->getCode() ?: 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }
}