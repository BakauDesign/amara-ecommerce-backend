<?php

namespace App\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class AuthMiddleware
{
    /**
     * Memverifikasi token JWT dan mengembalikan payload jika valid
     */
    public static function authenticate(): object
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

        if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
            throw new Exception("Unauthorized: Token tidak ditemukan.", 401);
        }

        $token = str_replace('Bearer ', '', $authHeader);

        try {
            // Decode token menggunakan secret key dari .env
            $decoded = JWT::decode($token, new Key($_ENV['JWT_SECRET'], 'HS256'));
            return $decoded;
        } catch (Exception $e) {
            throw new Exception("Unauthorized: Token tidak valid atau kadaluwarsa.", 401);
        }
    }
}