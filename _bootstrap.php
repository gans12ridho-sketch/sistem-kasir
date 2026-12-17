<?php
/**
 * Bootstrap API: sesi, koneksi database, respons JSON, dan pengamanan (login & CSRF).
 */
date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

/** Kirim respons JSON dan hentikan eksekusi */
function out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Ambil body JSON dari request */
function input(): array
{
    $j = json_decode(file_get_contents('php://input'), true);
    return is_array($j) ? $j : [];
}

function method(): string
{
    return $_SERVER['REQUEST_METHOD'] ?? 'GET';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function require_auth(): void
{
    if (empty($_SESSION['admin_id'])) {
        out(['ok' => false, 'message' => 'Sesi habis. Silakan login kembali.'], 401);
    }
}

function require_csrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        out(['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
    }
}
