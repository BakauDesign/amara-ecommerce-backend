<?php

namespace App\Model;

class UserSeller
{
    public ?int $id_seller = null;      // PK: SMALLINT AUTO_INCREMENT
    public ?string $nama_lengkap = null; // VARCHAR(50) NOT NULL
    public ?string $username = null;     // VARCHAR(30) NOT NULL UNIQUE
    public ?string $password = null;     // VARCHAR(60) NOT NULL
    public ?string $url_avatar = null;   // TEXT DEFAULT NULL
    public ?string $role = null;         // VARCHAR(10) NOT NULL

    /**
     * Constructor dengan parameter nullable untuk fleksibilitas manipulasi data
     */
    public function __construct(
        ?int $id_seller = null,
        ?string $nama_lengkap = null,
        ?string $username = null,
        ?string $password = null,
        ?string $url_avatar = null,
        ?string $role = 'seller' // Default role langsung diset ke 'seller'
    ) {
        $this->id_seller = $id_seller;
        $this->nama_lengkap = $nama_lengkap;
        $this->username = $username;
        $this->password = $password;
        $this->url_avatar = $url_avatar;
        $this->role = $role;
    }
}