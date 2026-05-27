<?php

namespace App\Repository;

use App\Model\UserCustomer;
use PDO;

class UserCustomerRepository
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Mencari customer berdasarkan ID (Untuk kebutuhan profilling/detail)
     */
    public function findById(int $id_customer): ?UserCustomer
    {
        $statement = $this->connection->prepare(
            "SELECT id_customer, alamat, nama_lengkap, url_avatar 
             FROM customer WHERE id_customer = ?"
        );
        $statement->execute([$id_customer]);

        try {
            if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                // Kolom no_whatsapp, password, dan role akan otomatis bernilai null
                return new UserCustomer(
                    id_customer: (int)$row['id_customer'],
                    nama_lengkap: $row['nama_lengkap'],
                    alamat: $row['alamat'],
                    url_avatar: $row['url_avatar']
                );
            }
            return null;
        } finally {
            $statement->closeCursor();
        }
    }

    /**
     * Mencari customer berdasarkan nomor WhatsApp
     */
    public function findByWhatsapp(string $no_whatsapp): ?UserCustomer
    {
        $statement = $this->connection->prepare(
            "SELECT id_customer, nama_lengkap, alamat, no_whatsapp, password, url_avatar, role 
             FROM customer WHERE no_whatsapp = ?"
        );
        $statement->execute([$no_whatsapp]);

        try {
            if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                return new UserCustomer(
                    id_customer: (int)$row['id_customer'],
                    nama_lengkap: $row['nama_lengkap'],
                    alamat: $row['alamat'],
                    no_whatsapp: $row['no_whatsapp'],
                    password: $row['password'],
                    url_avatar: $row['url_avatar'],
                    role: $row['role']
                );
            }
            return null;
        } finally {
            $statement->closeCursor();
        }
    }

    /**
    * Menyimpan data customer baru secara dinamis
    */
    public function save(UserCustomer $user): UserCustomer
    {
        $fields = [];
        $placeholders = [];
        $params = [];

        // Daftar properti yang akan dicek
        $data = [
            'nama_lengkap' => $user->nama_lengkap,
            'alamat'       => $user->alamat,
            'no_whatsapp'  => $user->no_whatsapp,
            'password'     => $user->password,
            'url_avatar'   => $user->url_avatar,
            'role'         => $user->role
        ];

        foreach ($data as $column => $value) {
            // Hanya masukkan kolom yang memiliki nilai (tidak null)
            if ($value !== null) {
                $fields[] = $column;
                $placeholders[] = "?";
                $params[] = $value;
            }
        }

        if (empty($fields)) {
            throw new \Exception("Tidak ada data yang dapat disimpan.");
        }

        $query = "INSERT INTO customer (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";

        $statement = $this->connection->prepare($query);
        $statement->execute($params);

        // Set ID yang dihasilkan ke objek model
        $user->id_customer = (int)$this->connection->lastInsertId();

        return $user;
    }

    /**
    * Memperbarui data secara dinamis (hanya kolom yang diisi)
    */
    public function update(UserCustomer $user): UserCustomer
    {
        $fields = [];
        $params = [];

        // Cek satu per satu properti yang tidak null
        if ($user->nama_lengkap !== null) {
            $fields[] = "nama_lengkap = ?";
            $params[] = $user->nama_lengkap;
        }
        if ($user->alamat !== null) {
            $fields[] = "alamat = ?";
            $params[] = $user->alamat;
        }
        if ($user->no_whatsapp !== null) {
            $fields[] = "no_whatsapp = ?";
            $params[] = $user->no_whatsapp;
        }
        if ($user->password !== null) {
            $fields[] = "password = ?";
            $params[] = $user->password;
        }
        if ($user->url_avatar !== null) {
            $fields[] = "url_avatar = ?";
            $params[] = $user->url_avatar;
        }

        if (empty($fields)) {
            return $user; // Tidak ada yang diupdate
        }

        // Gabungkan array fields menjadi string query
        $query = "UPDATE customer SET " . implode(', ', $fields) . " WHERE id_customer = ?";
        $params[] = $user->id_customer;

        $statement = $this->connection->prepare($query);
        $statement->execute($params);

        return $user;
    }
}