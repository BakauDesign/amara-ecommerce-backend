<?php

namespace App\Controller;

class ParentController
{
    /**
     * Helper untuk mengirim respons JSON yang seragam
     */
    protected function sendResponse(int $statusCode, bool $success, string $message, $data = null): void
    {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data'    => $data
        ]);
        exit;
    }
}