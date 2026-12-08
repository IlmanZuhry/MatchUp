<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$dbname = 'db_matchup';
$username = 'root';
$password = ''; // Kosongkan jika default Laragon/XAMPP

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Helper format rupiah & persentase kehadiran
function formatRupiah($angka) {
    return 'Rp' . number_format($angka, 0, ',', '.');
}

function getAttendanceRate($attended, $total) {
    if ($total == 0) return 100;
    return round(($attended / $total) * 100);
}
?>