<?php

ini_set('display_errors', '0');
require_once __DIR__ . '/../classes/ChatbotService.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function respondJson(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        respondJson(405, ['error' => 'Metode tidak diizinkan.']);
    }

    $decoded = json_decode((string)file_get_contents('php://input'), true);
    $rawMessage = is_array($decoded) ? ($decoded['pesan'] ?? '') : '';
    $message = is_string($rawMessage) ? trim($rawMessage) : '';
    $length = mb_strlen($message, 'UTF-8');

    if ($length < 1 || $length > 500) {
        respondJson(400, ['error' => 'Panjang pesan harus 1-500 karakter.']);
    }

    echo json_encode((new ChatbotService())->reply($message), JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respondJson(503, ['error' => 'Layanan bermasalah, coba lagi nanti.']);
}
