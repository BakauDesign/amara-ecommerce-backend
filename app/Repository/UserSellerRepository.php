<?php

namespace App\Repository;

use App\Model\UserSeller;
use PDO;

class UserSellerRepository
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Mencari data seller berdasarkan ID
     */
    public function findById(int $id_seller): ?UserSeller
    {
        $statement = $this->connection->prepare(
            "SELECT id_seller, nama_lengkap, username, password, url_avatar, role 
             FROM seller WHERE id_seller = ?"
        );
        $statement->execute([$id_seller]);

        try {
            if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                return new UserSeller(
                    id_seller: (int)$row['id_seller'],
                    nama_lengkap: $row['nama_lengkap'],
                    username: $row['username'],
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
     * Mencari seller berdasarkan username (digunakan untuk login)
     */
    public function findByUsername(string $username): ?UserSeller
    {
        $statement = $this->connection->prepare(
            "SELECT id_seller, nama_lengkap, username, password, url_avatar, role 
             FROM seller WHERE username = ?"
        );
        $statement->execute([$username]);

        try {
            if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                return new UserSeller(
                    id_seller: (int)$row['id_seller'],
                    nama_lengkap: $row['nama_lengkap'],
                    username: $row['username'],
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
     * Memperbarui data seller secara dinamis (hanya kolom yang diisi)
     */
    public function update(UserSeller $user): UserSeller
    {
        $fields = [];
        $params = [];

        // Pengecekan dinamis untuk menghindari overwriting data lama
        if ($user->nama_lengkap !== null) {
            $fields[] = "nama_lengkap = ?";
            $params[] = $user->nama_lengkap;
        }
        if ($user->username !== null) {
            $fields[] = "username = ?";
            $params[] = $user->username;
        }
        if ($user->password !== null) {
            $fields[] = "password = ?";
            $params[] = $user->password;
        }
        if ($user->url_avatar !== null) {
            $fields[] = "url_avatar = ?";
            $params[] = $user->url_avatar;
        }

        // Jika tidak ada data yang diubah, kembalikan objek langsung
        if (empty($fields)) {
            return $user;
        }

        // Gabungkan array fields menjadi query UPDATE
        $query = "UPDATE seller SET " . implode(', ', $fields) . " WHERE id_seller = ?";
        $params[] = $user->id_seller;

        $statement = $this->connection->prepare($query);
        $statement->execute($params);

        return $user;
    }
}