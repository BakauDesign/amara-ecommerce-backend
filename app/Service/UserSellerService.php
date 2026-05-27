<?php

namespace App\Service;

use App\Model\UserSeller;
use App\Repository\UserSellerRepository;
use Exception;

class UserSellerService
{
    private UserSellerRepository $userSellerRepository;

    public function __construct(UserSellerRepository $userSellerRepository)
    {
        $this->userSellerRepository = $userSellerRepository;
    }

    /**
     * Mendapatkan data profil minimal seller berdasarkan ID
     */
    public function getSeller(int $id_seller): UserSeller
    {
        $seller = $this->userSellerRepository->findById($id_seller);

        if ($seller === null) {
            throw new Exception("Akun seller tidak ditemukan.", 404);
        }

        return $seller;
    }

    /**
     * Logika Autentikasi Login Seller
     */
    public function login(string $username, string $password): UserSeller
    {
        if (empty($username) || empty($password)) {
            throw new Exception("Username dan password wajib diisi.");
        }

        // 1. Cari seller berdasarkan username
        $seller = $this->userSellerRepository->findByUsername($username);

        // 2. Verifikasi kecocokan password berformat Bcrypt hash
        if ($seller === null || !password_verify($password, $seller->password)) {
            throw new Exception("Username atau password salah.");
        }

        return $seller;
    }

    /**
     * Memperbarui profil seller beserta upload avatar
     */
    public function updateProfile(int $id_seller, array $request, ?array $avatarFile = null): UserSeller
    {
        $currentSeller = $this->userSellerRepository->findById($id_seller);
        if ($currentSeller === null) {
            throw new Exception("Akun seller tidak ditemukan.", 404);
        }

        // 1. Validasi: Jika username diubah, cek apakah sudah dipakai seller lain
        if (!empty($request['username']) && $request['username'] !== $currentSeller->username) {
            $existingSeller = $this->userSellerRepository->findByUsername($request['username']);
            if ($existingSeller !== null && $existingSeller->id_seller !== $id_seller) {
                throw new Exception("Username sudah digunakan oleh akun lain.");
            }
        }

        // 2. Tentukan nilai url_avatar default dari data lama
        $urlAvatar = $currentSeller->url_avatar;

        // Logika Penanganan Upload Gambar Avatar (Sama seperti sebelumnya)
        if ($avatarFile && $avatarFile['error'] === UPLOAD_ERR_OK) {
            $fileExtension = pathinfo($avatarFile['name'], PATHINFO_EXTENSION);
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (!in_array(strtolower($fileExtension), $allowedExtensions)) {
                throw new Exception("Format gambar tidak valid. Hanya mendukung JPG, JPEG, PNG, dan WEBP.");
            }

            if ($avatarFile['size'] > 5 * 1024 * 1024) {
                throw new Exception("Ukuran gambar terlalu besar. Maksimal 5MB.");
            }

            $cleanFileName = preg_replace("/[^a-zA-Z0-9.]/", "_", $avatarFile['name']);
            $newFileName = date('Ymd_His') . '_' . $cleanFileName;
            $uploadDir = __DIR__ . '/../../public/assets/images/';
            
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $targetFilePath = $uploadDir . $newFileName;

            if (move_uploaded_file($avatarFile['tmp_name'], $targetFilePath)) {
                $urlAvatar = '/assets/images/' . $newFileName; // Menggunakan file baru
            } else {
                throw new Exception("Gagal mengunggah file avatar seller ke server.");
            }
        }

        // 3. Siapkan entity model untuk dynamic update
        $seller = new UserSeller();
        $seller->id_seller    = $id_seller;
        $seller->nama_lengkap = $request['nama_lengkap'] ?? null;
        $seller->username     = $request['username'] ?? null;
        
        // Jika tidak upload file baru, nilainya adalah $currentSeller->url_avatar (string), bukan null.
        // Agar Repository tidak ikut mengeksekusi update kolom ini jika nilainya sama, 
        // kita bisa set null di model jika nilainya sama dengan yang lama, ATAU biarkan saja terupdate dengan nilai yang sama.
        $seller->url_avatar   = ($urlAvatar !== $currentSeller->url_avatar) ? $urlAvatar : null;

        $seller->password = null;
        $seller->role     = null;

        // Jalankan perintah update ke database
        $this->userSellerRepository->update($seller);

        // 4. RETURN DATA LENGKAP UNTUK CONTROLLER (Gabungan data lama dan baru)
        return new UserSeller(
            id_seller: $id_seller,
            nama_lengkap: $request['nama_lengkap'] ?? $currentSeller->nama_lengkap,
            username: $request['username'] ?? $currentSeller->username,
            password: null,
            url_avatar: $urlAvatar, // Aman membawa string path gambar (lama/baru) ke controller
            role: $currentSeller->role // Aman membawa string 'seller' kembali ke controller
        );
    }

    /**
     * Mengubah password seller
     */
    public function changePassword(int $id_seller, string $newPassword): UserSeller
    {
        if (empty($newPassword)) {
            throw new Exception("Password baru wajib diisi.");
        }

        if (strlen($newPassword) < 6) {
            throw new Exception("Password minimal harus 6 karakter.");
        }

        $seller = new UserSeller();
        $seller->id_seller = $id_seller;
        $seller->password  = password_hash($newPassword, PASSWORD_BCRYPT);

        // Set null field lainnya agar aman dalam dynamic update
        $seller->nama_lengkap = null;
        $seller->username     = null;
        $seller->url_avatar   = null;
        $seller->role         = null;

        return $this->userSellerRepository->update($seller);
    }
}