<?php

namespace App\Controller;


use App\Service\UserCustomerService;
use App\Middleware\AuthMiddleware;
use Firebase\JWT\JWT;

use Exception;

class UserCustomerController extends ParentController
{
    private UserCustomerService $userCustomerService;

    public function __construct(UserCustomerService $userCustomerService)
    {
        $this->userCustomerService = $userCustomerService;
    }

    /**
     * Endpoint untuk mendapatkan data profil customer yang sedang login (GET)
     * URL: /api/customer/profile
     */
    public function getProfile(): void
    {
        try {
            // 1. Ambil ID customer dari Token JWT secara aman
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses ditolak.", 403);
            }

            $id_customer = (int)$decoded->id_customer;

            // 2. Panggil service layer
            $user = $this->userCustomerService->getCustomer($id_customer);

            // 3. Kirim data yang dibutuhkan Frontend
            $this->sendResponse(200, true, "Data profil berhasil dimuat.", [
                'nama_lengkap' => $user->nama_lengkap,
                'url_avatar'   => $user->url_avatar,
                'alamat'       => $user->alamat
            ]);
        } catch (Exception $e) {
            $code = $e->getCode() ?: 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint untuk pendaftaran (POST)
     * Setelah sukses, langsung mengembalikan token JWT (Auto-Login)
     */
    public function register(): void
    {
        try {
            // 1. Mengambil data dari formData via $_POST
            $request = [
                'nama_lengkap' => $_POST['nama_lengkap'] ?? null,
                'no_whatsapp'  => $_POST['no_whatsapp'] ?? null,
                'password'     => $_POST['password'] ?? null,
            ];

            // 2. Buat akun melalui Service
            $user = $this->userCustomerService->createAccount($request);

            // 3. Generate Payload JWT sesuai dengan UserCustomerJWTPayload
            $payload = [
                'iss'          => 'amara-ecommerce',
                'iat'          => time(),
                'exp'          => time() + (int)$_ENV['JWT_ACCESS_TOKEN_EXPIRED'],
                'aud'          => 'amara-ecommerce', // Audiens aplikasi frontend
                'sub'          => (string)$user->id_customer,  // Subject token
                'nama_lengkap' => $user->nama_lengkap,
                'role'         => 'customer',
                'id_customer'  => (string)$user->id_customer
            ];

            // 4. Encode menjadi token string
            $jwt = JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');

            // 5. Kirim respons sukses beserta token ke Frontend
            $this->sendResponse(201, true, "Akun berhasil dibuat dan otomatis masuk.", [
                'token' => $jwt,
                'user'  => [
                    'id_customer'  => $user->id_customer,
                    'nama_lengkap' => $user->nama_lengkap,
                    'url_avatar'   => $user->url_avatar
                ]
            ]);
        } catch (Exception $e) {
            $this->sendResponse(400, false, $e->getMessage());
        }
    }

    /**
     * Endpoint untuk login (POST)
     */
    public function login(): void
    {
        try {
            $no_whatsapp = $_POST['no_whatsapp'] ?? '';
            $password = $_POST['password'] ?? '';

            if (empty($no_whatsapp) || empty($password)) {
                throw new Exception("Nomor WhatsApp dan password wajib diisi.");
            }

            $user = $this->userCustomerService->login($no_whatsapp, $password);

            // Payload untuk JWT
            $payload = [
                'iss' => 'amara-ecommerce',
                'iat' => time(),
                'exp' => time() + (int)$_ENV['JWT_ACCESS_TOKEN_EXPIRED'],
                'id_customer' => $user->id_customer,
                'nama_lengkap' => $user->nama_lengkap,
                'role'         => $user->role,
                'url_avatar'   => $user->url_avatar
            ];

            $jwt = JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');

            $this->sendResponse(200, true, "Login berhasil.", [
                'token' => $jwt,
                'user'  => [
                    'id_customer' => $user->id_customer,
                    'nama_lengkap' => $user->nama_lengkap,
                    'url_avatar'   => $user->url_avatar
                ]
            ]);
        } catch (Exception $e) {
            $this->sendResponse(401, false, $e->getMessage());
        }
    }

    /**
     * Endpoint Update Profil (POST)
     */
    public function updateProfile(): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses ditolak.", 403);
            }

            $id_customer = (int) $decoded->id_customer;

            // Data teks dari $_POST
            $request = [
                'nama_lengkap' => $_POST['nama_lengkap'] ?? null,
                'alamat'       => $_POST['alamat'] ?? null,
                'no_whatsapp'  => $_POST['no_whatsapp'] ?? null,
            ];

            // Data file dari $_FILES
            $avatarFile = $_FILES['avatar'] ?? null;

            // Kirim $avatarFile ke Service
            $user = $this->userCustomerService->updateProfile($id_customer, $request, $avatarFile);

            $payload = [
                'iss' => 'amara-ecommerce',
                'iat' => time(),
                'exp' => time() + (int)$_ENV['JWT_ACCESS_TOKEN_EXPIRED'],
                'id_customer' => $user->id_customer,
                'nama_lengkap' => $user->nama_lengkap,
                'url_avatar'   => $user->url_avatar,
                'role'         => $user->role
            ];

            $jwt = JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');

            $this->sendResponse(200, true, "Profil berhasil diperbarui.", [
                'token' => $jwt,
                'user' => [
                    'nama_lengkap' => $user->nama_lengkap,
                    'no_whatsapp'  => $user->no_whatsapp,
                    'alamat'       => $user->alamat,
                    'url_avatar'   => $user->url_avatar
                ]
            ]);
        } catch (Exception $e) {
            $code = $e->getCode() ?: 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint Ganti Password (Tanpa ID di URL)
     */
    public function changePassword(): void
    {
        try {
            $decoded = AuthMiddleware::authenticate();
            
            if ($decoded->role !== 'customer') {
                throw new Exception("Forbidden: Akses ditolak.", 403);
            }

            $id_customer = (int) $decoded->id_customer;
            $newPassword = $_POST['new_password'] ?? '';

            $this->userCustomerService->changePassword($id_customer, $newPassword);

            $this->sendResponse(200, true, "Password berhasil diperbarui.");
        } catch (Exception $e) {
            $code = $e->getCode() ?: 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }
}