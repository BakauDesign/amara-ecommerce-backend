<?php
// define('VIEW_PATH', __DIR__ . '/../app/View/');
require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

use App\Config\Database;

use App\App\Router;

use App\Repository\UserCustomerRepository;
use App\Service\UserCustomerService;
use App\Controller\UserCustomerController;

use App\Repository\UserSellerRepository;
use App\Service\UserSellerService;
use App\Controller\UserSellerController;

use App\Repository\ProdukRepository;
use App\Repository\GaleriProdukRepository;
use App\Service\ProdukService;
use App\Controller\ProdukController;

use App\Repository\KeranjangRepository;
use App\Service\KeranjangService;
use App\Controller\KeranjangController;

use App\Repository\TransaksiRepository;
use App\Service\TransaksiService;
use App\Controller\TransaksiController;

use App\Service\LaporanService;
use App\Controller\LaporanController;

$dotenv = Dotenv::createImmutable(__DIR__, './../.env');
$dotenv->load();

// 1. Inisialisasi Database
$db = Database::getConnection();

// 2. Inisialisasi Repository & Service
$userCustomerRepository = new UserCustomerRepository($db);
$userCustomerService = new UserCustomerService($userCustomerRepository);

$userSellerRepository = new UserSellerRepository($db);
$userSellerService = new UserSellerService($userSellerRepository);

$produkRepository = new ProdukRepository($db);
$galeriProdukRepository = new GaleriProdukRepository($db);
$produkService = new ProdukService($produkRepository, $galeriProdukRepository);

$keranjangRepository = new KeranjangRepository($db);
$keranjangService = new KeranjangService($keranjangRepository, $produkRepository);

$transaksiRepository = new TransaksiRepository($db);
$transaksiService = new TransaksiService(
    $transaksiRepository, 
    $keranjangRepository, 
    $produkRepository, 
    $userCustomerRepository
);

$laporanService = new LaporanService($transaksiRepository);

// 3. Suntikkan Service ke Router
Router::$userCustomerService = $userCustomerService;
Router::$userSellerService = $userSellerService;
Router::$produkService = $produkService;
Router::$keranjangService = $keranjangService;
Router::$transaksiService = $transaksiService;
Router::$laporanService = $laporanService;

// 4. Definisi Route untuk Customer
Router::add('POST', '/api/customer/daftar', UserCustomerController::class, 'register');
Router::add('POST', '/api/customer/masuk', UserCustomerController::class, 'login');

// Route sebelumnya: /api/customer/profile/update/([0-9]+)
// Route baru:
Router::add('GET', '/api/customer/profil', UserCustomerController::class, 'getProfile');
Router::add('POST', '/api/customer/perbarui-profil', UserCustomerController::class, 'updateProfile');
Router::add('POST', '/api/customer/ganti-password', UserCustomerController::class, 'changePassword');

Router::add('GET',  '/api/customer/cart', KeranjangController::class, 'getCart');
Router::add('GET',  '/api/customer/cart/checkout-details', KeranjangController::class, 'getCheckoutDetails');
Router::add('POST', '/api/customer/cart/([0-9]+)', KeranjangController::class, 'addToCart');
Router::add('PATCH', '/api/customer/cart/update-quantity/([0-9]+)', KeranjangController::class, 'updateQuantity');
Router::add('PATCH', '/api/customer/cart/toggle-checkout/([0-9]+)', KeranjangController::class, 'toggleCheckout');
Router::add('DELETE', '/api/customer/cart/([0-9]+)', KeranjangController::class, 'deleteItem');

// Registrasi endpoint routing Seller
Router::add('GET', '/api/seller/profil', UserSellerController::class, 'getProfile');
Router::add('POST', '/api/seller/login', UserSellerController::class, 'login');
Router::add('POST', '/api/seller/perbarui-profil', UserSellerController::class, 'updateProfile');
Router::add('POST', '/api/seller/ganti-password', UserSellerController::class, 'changePassword');

// Endpoint Publik
Router::add('GET', '/api/produk', ProdukController::class, 'index');
Router::add('GET', '/api/produk/([a-zA-Z0-9-]+)', ProdukController::class, 'show'); // Parameter: $slug

// Endpoint Khusus Seller
Router::add('POST', '/api/seller/produk/create', ProdukController::class, 'create');
Router::add('POST', '/api/seller/produk/update/([0-9]+)', ProdukController::class, 'update'); // Parameter: $id_produk
Router::add('DELETE', '/api/seller/produk/delete/([0-9]+)', ProdukController::class, 'delete'); // Parameter: $id_produk

// 3. Registrasi Jalur API Customer (Transaksi)
Router::add('POST', '/api/customer/checkout', TransaksiController::class, 'checkout');
Router::add('GET',  '/api/customer/transactions', TransaksiController::class, 'getCustomerHistory');
Router::add('GET',  '/api/customer/transactions/([0-9]+)', TransaksiController::class, 'getCustomerTransactionDetail');
// Tambahkan di bagian registrasi jalur API Customer (Transaksi)
Router::add('GET', '/api/customer/transactions/invoice/([0-9]+)', TransaksiController::class, 'downloadInvoice');

// 4. Registrasi Jalur API Seller (Manajemen Pesanan)
Router::add('GET', '/api/seller/transactions/chart-revenue', TransaksiController::class, 'getRevenueChart');
Router::add('GET', '/api/seller/statistics', TransaksiController::class, 'getStatistics');
Router::add('GET',   '/api/seller/transactions', TransaksiController::class, 'getAllTransactions');
Router::add('GET',   '/api/seller/transactions/([0-9]+)', TransaksiController::class, 'getSellerTransactionDetail');
Router::add('PATCH', '/api/seller/transactions/status/([0-9]+)', TransaksiController::class, 'updateStatus');
Router::add('PATCH', '/api/seller/transactions/resi/([0-9]+)', TransaksiController::class, 'updateResi');

// Tambahkan di bagian registrasi jalur API Seller (Manajemen Pesanan)
Router::add('GET', '/api/seller/transactions/packingslip/([0-9]+)', TransaksiController::class, 'downloadPackingSlip');

Router::add('GET', '/api/seller/reports/transactions/excel', LaporanController::class, 'downloadTransaksiExcel');

// 5. Jalankan Router
Router::run();