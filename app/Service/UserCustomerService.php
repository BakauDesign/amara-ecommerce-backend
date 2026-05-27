<?php

namespace App\Service;

use App\Model\UserCustomer;
use App\Repository\UserCustomerRepository;
use Exception;

class UserCustomerService
{
    private UserCustomerRepository $userCustomerRepository;

    public function __construct(UserCustomerRepository $userCustomerRepository)
    {
        $this->userCustomerRepository = $userCustomerRepository;
    }

    /**
     * Mendapatkan profil lengkap customer berdasarkan ID
     */
    public function getCustomer(int $id_customer): UserCustomer
    {
        $customer = $this->userCustomerRepository->findById($id_customer);

        if ($customer === null) {
            throw new Exception("Customer tidak ditemukan.", 404);
        }

        return $customer;
    }

    /**
     * Logika untuk pendaftaran akun baru
     */
    public function createAccount(array $request): UserCustomer
    {
        // 1. Validasi Input Dasar
        if (empty($request['no_whatsapp']) || empty($request['nama_lengkap']) || empty($request['password'])) {
            throw new Exception("Nomor WhatsApp, nama lengkap, dan password wajib diisi.");
        }

        // 2. Cek apakah nomor WhatsApp sudah terdaftar
        $existingUser = $this->userCustomerRepository->findByWhatsapp($request['no_whatsapp']);
        if ($existingUser !== null) {
            throw new Exception("Nomor WhatsApp sudah terdaftar. Silakan gunakan nomor lain.");
        }

        // 3. Persiapkan Model dan Hash Password
        $user = new UserCustomer();
        $user->nama_lengkap = $request['nama_lengkap'];
        $user->no_whatsapp = $request['no_whatsapp'];
        $user->role = "customer"; // Default role
        
        // Menggunakan Bcrypt untuk keamanan password (standar PHP 8.1+)
        $user->password = password_hash($request['password'], PASSWORD_BCRYPT);

        // 4. Simpan ke database melalui Repository
        return $this->userCustomerRepository->save($user);
    }

    /**
     * Logika untuk autentikasi (Login)
     */
    public function login(string $no_whatsapp, string $password): UserCustomer
    {
        // 1. Cari user berdasarkan nomor WhatsApp
        $user = $this->userCustomerRepository->findByWhatsapp($no_whatsapp);

        // 2. Verifikasi keberadaan user dan kecocokan password
        if ($user === null || !password_verify($password, $user->password)) {
            throw new Exception("Nomor WhatsApp atau password salah.");
        }

        // 3. Kembalikan data user (untuk kemudian dibuatkan JWT di Controller)
        return $user;
    }

    /**
     * Memperbarui profil customer beserta upload avatar
     */
    public function updateProfile(int $id_customer, array $request, ?array $avatarFile = null): UserCustomer
    {
        // 1. Validasi WhatsApp unik (Logika sebelumnya)
        if (!empty($request['no_whatsapp'])) {
            $existingUser = $this->userCustomerRepository->findByWhatsapp($request['no_whatsapp']);
            if ($existingUser !== null && $existingUser->id_customer !== $id_customer) {
                throw new Exception("Nomor WhatsApp sudah terdaftar pada akun lain.");
            }
        }

        $urlAvatar = null;

        // 2. Logika Handling Upload File Gambar
        if ($avatarFile && $avatarFile['error'] === UPLOAD_ERR_OK) {
            // Validasi Ekstensi Gambar (Security Best Practice)
            $fileExtension = pathinfo($avatarFile['name'], PATHINFO_EXTENSION);
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (!in_array(strtolower($fileExtension), $allowedExtensions)) {
                throw new Exception("Format gambar tidak valid. Hanya mendukung JPG, JPEG, PNG, dan WEBP.");
            }

            // Validasi Ukuran File (Misal maks 2MB)
            if ($avatarFile['size'] > 5 * 1024 * 1024) {
                throw new Exception("Ukuran gambar terlalu besar. Maksimal 5MB.");
            }

            // Generate nama file: kombinasi tanggal (Ymd_His) + nama file asli (dibersihkan dari spasi)
            $cleanFileName = preg_replace("/[^a-zA-Z0-9.]/", "_", $avatarFile['name']);
            $newFileName = date('Ymd_His') . '_' . $cleanFileName;

            // Tentukan lokasi folder public/assets/images/
            $uploadDir = __DIR__ . '/../../public/assets/images/';
            
            // Buat folder jika belum ada
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $targetFilePath = $uploadDir . $newFileName;

            // Pindahkan file dari temp ke folder tujuan
            if (move_uploaded_file($avatarFile['tmp_name'], $targetFilePath)) {
                // Path relatif yang akan disimpan di DB agar bisa dipanggil oleh Frontend
                $urlAvatar = '/assets/images/' . $newFileName;
            } else {
                throw new Exception("Gagal mengunggah file avatar ke server.");
            }
        }

        // 3. Siapkan model untuk update dinamis
        $user = new UserCustomer();
        $user->id_customer = $id_customer;
        $user->nama_lengkap = $request['nama_lengkap'] ?? null;
        $user->alamat       = $request['alamat'] ?? null;
        $user->no_whatsapp  = $request['no_whatsapp'] ?? null;
        
        // Jika tidak ada upload file baru, $urlAvatar bernilai null.
        // Karena Repository kita bertipe Dynamic Update, field url_avatar di DB tidak akan tertimpa null.
        $user->url_avatar   = $urlAvatar; 

        $user->password = null;
        $user->role     = null;

        return $this->userCustomerRepository->update($user);
    }

    /**
     * Mengubah password customer
     */
    public function changePassword(int $id_customer, string $newPassword): UserCustomer
    {
        // 1. Validasi input
        if (empty($newPassword)) {
            throw new Exception("Password baru wajib diisi.");
        }

        if (strlen($newPassword) < 6) {
            throw new Exception("Password minimal harus 6 karakter untuk keamanan.");
        }

        // 2. Siapkan model hanya dengan data password yang sudah di-hash
        $user = new UserCustomer();
        $user->id_customer = $id_customer;
        $user->password    = password_hash($newPassword, PASSWORD_BCRYPT);

        // Set field lainnya ke null agar tidak ikut diperbarui
        $user->nama_lengkap = null;
        $user->alamat       = null;
        $user->no_whatsapp  = null;
        $user->url_avatar   = null;
        $user->role         = null;

        return $this->userCustomerRepository->update($user);
    }
}