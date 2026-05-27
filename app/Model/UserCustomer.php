<?php

namespace App\Model;

class UserCustomer
{
    public ?int $id_customer = null; // PK: SMALLINT AUTO_INCREMENT
    public ?string $nama_lengkap;    // VARCHAR(50)
    public ?string $alamat = null;  // TEXT DEFAULT NULL
    public ?string $no_whatsapp;     // VARCHAR(20)
    public ?string $password;        // VARCHAR(60)
    public ?string $url_avatar = null; // TEXT DEFAULT NULL
    public ?string $role;            // VARCHAR(10)

    /**
     * Constructor optional untuk mempermudah inisialisasi objek
     */
    /**
     * Constructor dengan parameter nullable untuk fleksibilitas objek
     */
    public function __construct(
        ?int $id_customer = null,
        ?string $nama_lengkap = null,
        ?string $alamat = null,
        ?string $no_whatsapp = null,
        ?string $password = null,
        ?string $url_avatar = null,
        ?string $role = null
    ) {
        $this->id_customer = $id_customer;
        $this->nama_lengkap = $nama_lengkap;
        $this->alamat = $alamat;
        $this->no_whatsapp = $no_whatsapp;
        $this->password = $password;
        $this->url_avatar = $url_avatar;
        $this->role = $role;
    }
}