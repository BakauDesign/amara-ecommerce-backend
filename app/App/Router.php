<?php

namespace App\App;

class Router
{
    private static array $routes = [];
    
    // Properti service untuk Amara Ecommerce
    public static $userCustomerService;
    public static $userSellerService;
    public static $produkService;
    public static $keranjangService;
    public static $transaksiService;
    public static $laporanService;

    public static function add(string $method, string $path, string $controller, string $function): void
    {
        self::$routes[] = [
            'method' => $method,
            'path' => $path,
            'controller' => $controller,
            'function' => $function
        ];
    }

    public static function run(): void
    {
        $path = '/';
        if (isset($_SERVER['PATH_INFO'])) {
            $path = $_SERVER['PATH_INFO'];
        }

        $method = $_SERVER['REQUEST_METHOD'];

        if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
        $rawInput = file_get_contents('php://input');
        $jsonData = json_decode($rawInput, true);
        
            // Satukan ke $_POST agar kode controller di atas tidak perlu diubah
            if ($jsonData) {
                $_POST = $jsonData;
            }
        }

        foreach (self::$routes as $route) {
            // Menangani routing dengan regex agar bisa menerima parameter (seperti ID atau Slug)
            $pattern = "#^" . $route['path'] . "$#";
            
            if (preg_match($pattern, $path, $variables) && $method == $route['method']) {

                $controllerClass = $route['controller'];
                $function = $route['function'];

                // Logika Dependency Injection Service ke Controller
                $service = null;
                if ($controllerClass === \App\Controller\UserCustomerController::class) {
                    $service = self::$userCustomerService;
                } elseif ($controllerClass === \App\Controller\UserSellerController::class) {
                    $service = self::$userSellerService;
                } elseif ($controllerClass === \App\Controller\ProdukController::class) {
                    $service = self::$produkService; // Tambahkan ini
                } elseif ($controllerClass === \App\Controller\KeranjangController::class) {
                    $service = self::$keranjangService; // Tambahkan ini
                } elseif ($controllerClass === \App\Controller\TransaksiController::class) {
                    $service = self::$transaksiService;
                } elseif ($controllerClass === \App\Controller\LaporanController::class) {
                    $service = self::$laporanService;
                }

                // Inisialisasi controller dengan service yang sesuai
                $controller = new $controllerClass($service); 
                
                array_shift($variables);
                call_user_func_array([$controller, $function], $variables);

                return;
            }
        }

        // Respons jika route tidak ditemukan
        header('Content-Type: application/json');
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "ENDPOINT NOT FOUND"
        ]);
    }
}