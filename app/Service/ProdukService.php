<?php

namespace App\Service;

use App\Model\Produk;
use App\Model\GaleriProduk;
use App\Repository\ProdukRepository;
use App\Repository\GaleriProdukRepository;
use Exception;

class ProdukService
{
    private ProdukRepository $produkRepository;
    private GaleriProdukRepository $galeriProdukRepository;

    public function __construct(
        ProdukRepository $produkRepository, 
        GaleriProdukRepository $galeriProdukRepository
    ) {
        $this->produkRepository = $produkRepository;
        $this->galeriProdukRepository = $galeriProdukRepository;
    }

    /**
     * Mendapatkan semua produk dengan filter, pencarian, dan sorting harga
     */
    public function getAllProducts(?string $kategori = null, ?string $sortBy = null, ?string $search = null): array
    {
        return $this->produkRepository->findAll($kategori, $sortBy, $search);
    }

    /**
     * Mendapatkan detail produk beserta seluruh foto galerinya berdasarkan Slug
     */
    public function getProductDetail(string $slug): array
    {
        $produk = $this->produkRepository->findBySlug($slug);
        if ($produk === null) {
            throw new Exception("Produk tidak ditemukan.", 404);
        }

        // Ambil gambar pendukung dari galeri_produk
        $galeri = $this->galeriProdukRepository->findByProdukId($produk->id_produk);

        $produk->galeri = $galeri;

        return [
            'produk' => $produk,
        ];
    }

    /**
     * Menambahkan produk baru beserta galeri foto sekaligus
     */
    public function createProduct(array $request, array $coverFile, ?array $sizeGuideFile = null, ?array $galleryFiles = null): Produk
    {
        if (empty($request['nama_produk']) || empty($request['kategori']) || !isset($request['stok']) || empty($request['harga_asli'])) {
            throw new Exception("Nama produk, kategori, stok, dan harga asli wajib diisi.");
        }

        $slug = $this->generateSlug($request['nama_produk']);
        if ($this->produkRepository->findBySlug($slug) !== null) {
            throw new Exception("Produk dengan nama serupa sudah ada.");
        }

        $hargaAsli = (int)$request['harga_asli'];
        $diskon = !empty($request['diskon']) ? (int)$request['diskon'] : null;
        $hargaDiskon = ($diskon !== null && $diskon > 0) ? $hargaAsli - ($hargaAsli * ($diskon / 100)) : null;

        $urlCover = $this->uploadFile($coverFile, 'cover_');
        $urlSizeGuide = ($sizeGuideFile && $sizeGuideFile['error'] === UPLOAD_ERR_OK) ? $this->uploadFile($sizeGuideFile, 'size_guide_') : null;

        $produk = new Produk();
        $produk->nama_produk        = $request['nama_produk'];
        $produk->slug               = $slug;
        $produk->kategori           = $request['kategori'];
        $produk->stok               = (int)$request['stok'];
        $produk->deskripsi          = $request['deskripsi'] ?? '';
        $produk->url_cover          = $urlCover;
        $produk->url_panduan_ukuran = $urlSizeGuide;
        $produk->harga_asli         = $hargaAsli;
        $produk->diskon             = $diskon;
        $produk->harga_diskon       = $hargaDiskon;

        $savedProduct = $this->produkRepository->save($produk);

        if ($galleryFiles && !empty($galleryFiles['name'][0])) {
            foreach ($galleryFiles['name'] as $index => $name) {
                if ($galleryFiles['error'][$index] === UPLOAD_ERR_OK) {
                    
                    $singleFile = [
                        'name'     => $galleryFiles['name'][$index],
                        'type'     => $galleryFiles['type'][$index],
                        'tmp_name' => $galleryFiles['tmp_name'][$index],
                        'error'    => $galleryFiles['error'][$index],
                        'size'     => $galleryFiles['size'][$index]
                    ];

                    $urlGambar = $this->uploadFile($singleFile, 'gallery_');

                    if ($urlGambar) {
                        $galeri = new GaleriProduk();
                        $galeri->id_produk  = $savedProduct->id_produk;
                        $galeri->url_gambar = $urlGambar;

                        $this->galeriProdukRepository->save($galeri);
                    }
                }
            }
        }

        return $savedProduct;
    }

    /**
     * Memperbarui data produk secara dinamis (Akses: Seller)
     * REVISI: Jika ada file galeri baru, bersihkan galeri lama (Fisik & DB) sebelum diganti baru.
     */
    public function updateProduct(int $id_produk, array $request, ?array $coverFile = null, ?array $sizeGuideFile = null, ?array $galleryFiles = null): Produk
    {
        $currentProduct = $this->produkRepository->findById($id_produk);
        if ($currentProduct === null) {
            throw new Exception("Produk tidak ditemukan.", 404);
        }

        $produk = new Produk();
        $produk->id_produk = $id_produk;

        if (!empty($request['nama_produk']) && $request['nama_produk'] !== $currentProduct->nama_produk) {
            $newSlug = $this->generateSlug($request['nama_produk']);
            $existing = $this->produkRepository->findBySlug($newSlug);
            if ($existing !== null && $existing->id_produk !== $id_produk) {
                throw new Exception("Nama produk baru sudah digunakan.");
            }
            $produk->nama_produk = $request['nama_produk'];
            $produk->slug = $newSlug;
        }

        $hargaAsli = !empty($request['harga_asli']) ? (int)$request['harga_asli'] : $currentProduct->harga_asli;
        $diskon = isset($request['diskon']) ? ($request['diskon'] !== '' ? (int)$request['diskon'] : null) : $currentProduct->diskon;

        if (!empty($request['harga_asli']) || isset($request['diskon'])) {
            $produk->harga_asli = $hargaAsli;
            $produk->diskon = $diskon;
            if ($diskon !== null && $diskon > 0) {
                $produk->harga_diskon = $hargaAsli - ($hargaAsli * ($diskon / 100));
            } else {
                $produk->harga_diskon = null;
            }
        }

        $produk->kategori  = $request['kategori'] ?? null;
        $produk->stok      = isset($request['stok']) ? (int)$request['stok'] : null;
        $produk->deskripsi = $request['deskripsi'] ?? null;

        // Simpan file baru di DB (Berkas cover & size guide lama dibiarkan utuh di server demi snapshot transaksi)
        if ($coverFile && $coverFile['error'] === UPLOAD_ERR_OK) {
            $produk->url_cover = $this->uploadFile($coverFile, 'cover_');
        }
        
        if ($sizeGuideFile && $sizeGuideFile['error'] === UPLOAD_ERR_OK) {
            $produk->url_panduan_ukuran = $this->uploadFile($sizeGuideFile, 'size_guide_');
        }

        // AMARA REVISI LOGIC: Pengkondisian penggantian klaster galeri gambar
        if ($galleryFiles && isset($galleryFiles['name'])) {
            
            // NORMALISASI: Jika frontend mengirim satu file (string), ubah menjadi format array standar
            if (!is_array($galleryFiles['name'])) {
                $galleryFiles = [
                    'name'     => [$galleryFiles['name']],
                    'type'     => [$galleryFiles['type']],
                    'tmp_name' => [$galleryFiles['tmp_name']],
                    'error'    => [$galleryFiles['error']],
                    'size'     => [$galleryFiles['size']]
                ];
            }

            // Jalankan proses jika elemen pertama array nama tidak kosong
            if (!empty($galleryFiles['name'][0])) {
                
                // 1. Ambil daftar galeri lama berdasarkan id_produk
                $oldGalleries = $this->galeriProdukRepository->findByProdukId($id_produk);
                
                // 2. Loop hapus fisik berkas gambar di server dan record di database
                foreach ($oldGalleries as $oldGallery) {
                    $this->deletePhysicalFile($oldGallery->url_gambar);
                    $this->galeriProdukRepository->delete($oldGallery->id_galeri_produk);
                }

                // 3. Iterasi upload dan insert data klaster gambar galeri baru
                foreach ($galleryFiles['name'] as $index => $name) {
                    if ($galleryFiles['error'][$index] === UPLOAD_ERR_OK) {
                        $singleFile = [
                            'name'     => $galleryFiles['name'][$index],
                            'type'     => $galleryFiles['type'][$index],
                            'tmp_name' => $galleryFiles['tmp_name'][$index],
                            'error'    => $galleryFiles['error'][$index],
                            'size'     => $galleryFiles['size'][$index]
                        ];

                        $urlGambar = $this->uploadFile($singleFile, 'gallery_');

                        if ($urlGambar) {
                            $galeri = new GaleriProduk();
                            $galeri->id_produk  = $id_produk;
                            $galeri->url_gambar = $urlGambar;

                            $this->galeriProdukRepository->save($galeri);
                        }
                    }
                }
            }
        }

        return $this->produkRepository->update($produk);
    }

    /**
     * Menghapus Produk dari Sistem
     * REVISI: Hanya menghapus fisik galeri lama, cover dan panduan ukuran dibiarkan tetap ada.
     */
    public function deleteProduct(int $id_produk): void
    {
        $currentProduct = $this->produkRepository->findById($id_produk);
        if ($currentProduct === null) {
            throw new Exception("Produk tidak ditemukan.", 404);
        }

        // 1. Ambil semua daftar gambar di galeri pendukung sebelum produk dihapus di DB (mencegah kehilangan data tracking)
        $galleryImages = $this->galeriProdukRepository->findByProdukId($id_produk);

        // 2. Jalankan perintah delete di database (Relasi tabel di DB otomatis terhapus karena CASCADE)
        $this->produkRepository->delete($id_produk);

        // 3. Bersihkan berkas fisik KHUSUS klaster galeri saja dari server lokal storage
        foreach ($galleryImages as $image) {
            $this->deletePhysicalFile($image->url_gambar);
        }
    }

    /**
     * Helper internal untuk menghapus berkas fisik di storage server
     */
    private function deletePhysicalFile(?string $relativeFilePath): void
    {
        if (empty($relativeFilePath)) {
            return;
        }

        $physicalPath = __DIR__ . '/../../public' . $relativeFilePath;

        if (file_exists($physicalPath) && is_file($physicalPath)) {
            unlink($physicalPath);
        }
    }

    /**
     * Helper internal untuk memproses upload gambar produk
     */
    private function uploadFile(array $file, string $prefix): ?string
    {
        $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (!in_array(strtolower($fileExtension), $allowedExtensions)) {
            throw new Exception("Format gambar tidak valid. Hanya mendukung JPG, JPEG, PNG, dan WEBP.");
        }

        if ($file['size'] > 10 * 1024 * 1024) {
            throw new Exception("Ukuran berkas gambar terlalu besar. Maksimal 5MB.");
        }

        $cleanFileName = preg_replace("/[^a-zA-Z0-9.]/", "_", $file['name']);
        $newFileName = date('Ymd_His') . '_' . $prefix . $cleanFileName;
        $uploadDir = __DIR__ . '/../../public/assets/images/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
            return '/assets/images/' . $newFileName;
        }

        return null;
    }

    /**
     * Helper internal untuk mengubah teks nama produk menjadi format slug URL
     */
    private function generateSlug(string $text): string
    {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        $text = strtolower($text);

        if (empty($text)) {
            return 'n-a';
        }
        return $text;
    }
}