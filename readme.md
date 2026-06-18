
# Amara Ecommerce - Backend API 🚀

Repositori ini berisi *source code* backend untuk ekosistem aplikasi **Amara Ecommerce**. Dibangun menggunakan arsitektur **PHP Native (MVC/Service/Repository Pattern)** dengan implementasi *RESTful API* murni, tanpa bergantung pada *framework* besar seperti Laravel atau CodeIgniter.

## 🛠️ Tech Stack & Library

1. Bahasa Utama: PHP 8.x
2. Database: MySQL / MariaDB (via PDO)
3. Autentikasi: JSON Web Token (JWT)
4. Routing: Custom Native PHP Router Regex
5. PDF Generator: [Dompdf](https://github.com/dompdf/dompdf) (Invoice & Label Pengiriman)
6. Excel Generator: [PhpSpreadsheet](https://github.com/PHPOffice/PhpSpreadsheet) (Laporan Transaksi)



## 📋 Prasyarat Sistem

Sebelum menjalankan proyek ini, pastikan komputer/server kamu sudah terinstal:
1.  **PHP versi 8.0** atau lebih baru.
2.  **Composer** (Package Manager untuk PHP).
3.  **MySQL Server** (XAMPP, Laragon, atau DBeaver/Standalone).
4.  Ekstensi PHP yang wajib diaktifkan pada `php.ini`:
    * `extension=pdo_mysql` (Untuk koneksi database)
    * `extension=zip` (Wajib untuk generate format `.xlsx` via PhpSpreadsheet)
    * `extension=gd` atau `extension=mbstring` (Dibutuhkan oleh Dompdf/PhpSpreadsheet)

---

## 🚀 Panduan Instalasi & Menjalankan Server

Ikuti langkah-langkah berikut untuk menjalankan *backend* secara lokal di mesin kamu:

### 1. Kloning Repositori
Buka terminal dan lakukan kloning (atau ekstrak file `.zip` proyek ini):
```bash
git clone <url-repositori-amara-ecommerce>
cd amara-ecommerce
```

### 2. Instalasi Dependensi (Library)

Jalankan perintah Composer untuk mengunduh semua *library* pendukung (seperti JWT, Dompdf, dan PhpSpreadsheet) ke dalam folder `vendor/`:

```bash
composer install
```

### 3. Konfigurasi Database

1. Buka aplikasi manajemen database kamu (phpMyAdmin / DBeaver).
2. Buat database baru dengan nama `amara_ecommerce`.
3. *Import* file *schema* SQL yang sudah disediakan (biasanya bernama `database.sql` atau *dump* terakhir) untuk membuat struktur tabel `customer`, `seller`, `produk`, `keranjang`, `transaksi`, dll.
4. Pastikan kredensial koneksi di file inisialisasi database kamu (contoh: `.env` atau `Database.php`) sudah mengarah ke koneksi MySQL lokal dengan *username* (umumnya `root`) dan *password* yang tepat.

### 4. Menjalankan Development Server

Proyek ini menggunakan *entry-point* terpusat di folder `public/`. Untuk menyalakan server, jalankan perintah PHP *built-in server* berikut di terminal *root* proyek:

```bash
php -S localhost:5858 -t public
```

Server backend kini berjalan! API siap menerima *request* dari *Frontend* di alamat `http://localhost:5858/api/...`

---

## 📂 Struktur Direktori Utama

```text
amara-ecommerce/
├── app/
│   ├── App/             # Core Engine (Router Native, dll)
│   ├── Controller/      # Layer Controller (Menangkap Request HTTP & Validasi Header)
│   ├── Middleware/      # Layer Middleware (Proteksi Rute via JWT Auth)
│   ├── Model/           # Representasi Objek Database (DTO)
│   ├── Repository/      # Layer Repository (Eksekusi Query SQL PDO Murni)
│   └── Service/         # Layer Service (Orkestrasi Logika Bisnis & Database Transaction)
├── public/
│   └── index.php        # Pintu gerbang utama (Entry-point) & Registrasi Rute
├── vendor/              # Library pihak ketiga (di-generate oleh Composer)
├── composer.json        # Daftar dependensi proyek
└── README.md            # Dokumentasi proyek

```

---

## 🔐 Hak Akses & Middleware

Setiap *endpoint* API (kecuali *Login/Register*) diproteksi ketat menggunakan JWT Authentication. Pastikan selalu menyisipkan token pada *header request* di sisi Frontend:

```http
Authorization: Bearer <token_jwt_disini>
```

Sistem akan otomatis membedakan *role* (`customer` atau `seller`) berdasarkan isi *payload* token tersebut.

---

*Dibuat dan dirancang khusus untuk ekosistem Amara Ecommerce.*