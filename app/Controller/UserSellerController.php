<?php

namespace App\Controller;

use App\Service\UserSellerService;
use App\Middleware\AuthMiddleware;
use Firebase\JWT\JWT;
use Exception;

class UserSellerController extends ParentController
{
    private UserSellerService $userSellerService;

    public function __construct(UserSellerService $userSellerService)
    {
        $this->userSellerService = $userSellerService;
    }

    /**
     * Endpoint untuk mendapatkan data ringkas profil seller yang sedang login (GET)
     * URL: /api/seller/profile
     */
    public function getProfile(): void
    {
        try {
            // 1. Ambil ID seller dari token JWT dan validasi role
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Akses khusus seller ditolak.", 403);
            }

            $id_seller = (int)$decoded->id_seller;

            // 2. Ambil data melalui service layer
            $seller = $this->userSellerService->getSeller($id_seller);

            // 3. Kirim data esensial ke Frontend
            $this->sendResponse(200, true, "Data profil seller berhasil dimuat.", [
                'nama_lengkap' => $seller->nama_lengkap,
                'url_avatar'   => $seller->url_avatar
            ]);
        } catch (Exception $e) {
            $code = $e->getCode() ?: 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint Login Seller (POST)
     */
    public function login(): void
    {
        try {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            $seller = $this->userSellerService->login($username, $password);

            // Generate Payload JWT sesuai dengan UserSellerJWTPayload
            $payload = [
                'iss'          => 'amara-ecommerce',
                'iat'          => time(),
                'exp'          => time() + (int)$_ENV['JWT_ACCESS_TOKEN_EXPIRED'],
                'aud'          => 'amara-ecommerce',
                'sub'          => (string)$seller->id_seller,
                'nama_lengkap' => $seller->nama_lengkap,
                'role'         => 'seller',
                'url_avatar'   => $seller->url_avatar,
                'id_seller'    => (string)$seller->id_seller
            ];

            $jwt = JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');

            $this->sendResponse(200, true, "Login seller berhasil.", [
                'token' => $jwt,
                'user'  => [
                    'id_seller'    => $seller->id_seller,
                    'nama_lengkap' => $seller->nama_lengkap,
                    'username'     => $seller->username,
                    'url_avatar'   => $seller->url_avatar
                ]
            ]);
        } catch (Exception $e) {
            $this->sendResponse(401, false, $e->getMessage());
        }
    }

    /**
     * Endpoint Update Profil Seller (POST)
     */
    public function updateProfile(): void
    {
        try {
            // 1. Ambil data dari token JWT dan pastikan yang mengakses adalah seller
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Akses khusus seller ditolak.", 403);
            }

            $id_seller = (int)$decoded->id_seller;

            // 2. Ambil data teks dari $_POST dan file dari $_FILES
            $request = [
                'nama_lengkap' => $_POST['nama_lengkap'] ?? null,
                'username'     => $_POST['username'] ?? null,
            ];
            $avatarFile = $_FILES['avatar'] ?? null;

            // 3. Eksekusi update lewat Service
            $seller = $this->userSellerService->updateProfile($id_seller, $request, $avatarFile);

            $payload = [
                'iss' => 'amara-ecommerce',
                'iat' => time(),
                'exp' => time() + (int)$_ENV['JWT_ACCESS_TOKEN_EXPIRED'],
                'id_seller' => $seller->id_seller,
                'nama_lengkap' => $seller->nama_lengkap,
                'url_avatar'   => $seller->url_avatar,
                'role'         => $seller->role
            ];

            $jwt = JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');

            $this->sendResponse(200, true, "Profil seller berhasil diperbarui.", [
                'token' => $jwt,
                'user' => [
                    'nama_lengkap' => $seller->nama_lengkap,
                    'url_avatar'   => $seller->url_avatar
                ]
            ]);
        } catch (Exception $e) {
            $code = $e->getCode() ?: 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }

    /**
     * Endpoint Ubah Password Seller (POST)
     */
    public function changePassword(): void
    {
        try {
            // 1. Validasi token dan hak akses
            $decoded = AuthMiddleware::authenticate();
            if ($decoded->role !== 'seller') {
                throw new Exception("Forbidden: Akses khusus seller ditolak.", 403);
            }

            $id_seller = (int)$decoded->id_seller;
            $newPassword = $_POST['new_password'] ?? '';

            // 2. Eksekusi ganti password
            $this->userSellerService->changePassword($id_seller, $newPassword);

            $this->sendResponse(200, true, "Password seller berhasil diperbarui.");
        } catch (Exception $e) {
            $code = $e->getCode() ?: 400;
            $this->sendResponse($code, false, $e->getMessage());
        }
    }
}