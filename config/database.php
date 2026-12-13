<?php
declare(strict_types=1);

$host = '127.0.0.1';
$port = '3308';
$dbname = 'skillbridge';
$username = 'root';
$password = ''; // Isi jika MySQL lokal Anda menggunakan password.

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL XAMPP aktif, port 3308 benar, dan database skillbridge sudah diimpor. Detail: ' . htmlspecialchars($e->getMessage()));
}
