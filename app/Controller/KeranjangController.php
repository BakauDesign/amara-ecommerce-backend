<?php

namespace App\Controller;

use App\Service\KeranjangService;
use App\Middleware\AuthMiddleware;
use Exception;

class KeranjangController extends ParentController
{
    private KeranjangService $keranjangService;

    public function __construct(KeranjangService $keranjangService)
    {
        $this->keranjangService = $keranjangService;
    }

    /**
     * Endpoint: Mendapatkan seluruh data isi keranjang (GET)
     * URL: /api/customer/cart
     */
    public function getCart(): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses khusus customer ditolak.", 403);
            }

            $id_customer = (int)$decoded->id_customer;
            $cart = $this->keranjangService->getCart($id_customer);

            $this->sendResponse(200, true, "Data keranjang berhasil dimuat.", $cart);
        } catch (Exception $e) {
            $code = $e->getCode() ?: 500;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Mendapatkan ringkasan item untuk halaman Form Checkout (GET)
     * URL: /api/customer/cart/checkout-details
     */
    public function getCheckoutDetails(): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses khusus customer ditolak.", 403);
            }

            $id_customer = (int)$decoded->id_customer;
            $checkoutDetails = $this->keranjangService->getCheckoutFormDetails($id_customer);

            $this->sendResponse(200, true, "Data item checkout berhasil dimuat.", $checkoutDetails);
        } catch (Exception $e) {
            $code = $e->getCode() ?: 500;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Menambahkan produk ke dalam keranjang (POST)
     * URL: /api/customer/cart/add
     */
    public function addToCart(int $id): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses khusus customer ditolak.", 403);
            }

            $id_customer = (int)$decoded->id_customer;
            
            $kuantitas = isset($_POST['kuantitas']) ? (int)$_POST['kuantitas'] : null;
            // REVISI: Tangkap parameter checkout (Opsional)
            $checkout = isset($_POST['checkout']) ? filter_var($_POST['checkout'], FILTER_VALIDATE_BOOLEAN) : null;

            if ($kuantitas === null || $kuantitas <= 0) {
                throw new Exception("Parameter kuantitas wajib diisi dengan angka positif.", 400);
            }

            // REVISI: Oper parameter checkout ke Service
            $this->keranjangService->addToCart($id_customer, $id, $kuantitas, $checkout);

            $this->sendResponse(200, true, "Produk berhasil ditambahkan ke keranjang.");
        } catch (Exception $e) {
            $rawCode = $e->getCode();
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Mengubah kuantitas item keranjang (PATCH)
     * URL: /api/customer/cart/update-quantity/1
     */
    public function updateQuantity(int $id): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses khusus customer ditolak.", 403);
            }

            $id_customer = (int)$decoded->id_customer;
            
            $kuantitas = isset($_POST['kuantitas']) ? (int)$_POST['kuantitas'] : null;
            // REVISI: Tangkap parameter checkout (Opsional)
            $checkout = isset($_POST['checkout']) ? filter_var($_POST['checkout'], FILTER_VALIDATE_BOOLEAN) : null;

            if ($kuantitas === null || $kuantitas <= 0) {
                throw new Exception("Parameter kuantitas wajib diisi dengan angka positif.", 400);
            }

            // REVISI: Oper parameter checkout ke Service
            $this->keranjangService->updateQuantity($id_customer, $id, $kuantitas, $checkout);

            $this->sendResponse(200, true, "Kuantitas produk berhasil diperbarui.");
        } catch (Exception $e) {
            $rawCode = $e->getCode();
            $code = (is_numeric($rawCode) && $rawCode >= 100 && $rawCode <= 599) ? (int)$rawCode : 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Toggle status centang checkbox checkout produk (PATCH)
     * URL: /api/customer/cart/toggle-checkout/1
     */
    public function toggleCheckout(int $id): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses khusus customer ditolak.", 403);
            }

            $id_customer = (int)$decoded->id_customer;

            // Menangkap nilai boolean dari request formData
            $status = isset($_POST['status']) ? filter_var($_POST['status'], FILTER_VALIDATE_BOOLEAN) : false;

            if ($status === null) {
                throw new Exception("Parameter status wajib diisi.", 400);
            }

            $this->keranjangService->toggleCheckoutStatus($id_customer, $id, $status);

            $this->sendResponse(200, true, "Status checkout produk berhasil diperbarui.");
        } catch (Exception $e) {
            $code = $e->getCode() ?: 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint: Menghapus item dari daftar keranjang (DELETE - Semantik RESTful)
     * URL: /api/customer/cart/delete/([0-9]+)
     */
    public function deleteItem(int $id): void
    {
        try {
            // 1. Otentikasi & Proteksi Hak Akses
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses khusus customer ditolak.", 403);
            }

            $id_customer = (int)$decoded->id_customer;

            // 2. Eksekusi langsung menggunakan ID dari parameter URL segment
            $this->keranjangService->removeItem($id_customer, $id);

            $this->sendResponse(200, true, "Produk berhasil dihapus dari keranjang.");
        } catch (Exception $e) {
            $code = $e->getCode() ?: 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }
}