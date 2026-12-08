<?php
require_once '../config/database.php';

if (!isset($_SESSION['team_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$matchId = (int)$_POST['match_id'];
$challengerId = $_SESSION['team_id'];
$message = trim($_POST['message'] ?? '');

// Pastikan tidak menantang jadwal sendiri & jadwal masih OPEN
$stmt = $pdo->prepare("SELECT host_team_id, status FROM matches WHERE id = ?");
$stmt->execute([$matchId]);
$match = $stmt->fetch();

if (!$match || $match['status'] !== 'OPEN' || $match['host_team_id'] == $challengerId) {
    $_SESSION['error'] = "Jadwal tidak tersedia untuk diajukan.";
    header("Location: ../match_detail.php?id=$matchId");
    exit;
}

// Cek duplikasi pengajuan
$check = $pdo->prepare("SELECT id FROM match_requests WHERE match_id = ? AND challenger_team_id = ?");
$check->execute([$matchId, $challengerId]);
if ($check->fetch()) {
    $_SESSION['error'] = "Tim kamu sudah mengajukan sparring pada jadwal ini.";
    header("Location: ../match_detail.php?id=$matchId");
    exit;
}

$insert = $pdo->prepare("INSERT INTO match_requests (match_id, challenger_team_id, message) VALUES (?, ?, ?)");
$insert->execute([$matchId, $challengerId, $message]);

$_SESSION['success'] = "Pengajuan sparring berhasil dikirim! Tunggu konfirmasi dari kapten lawan.";
header("Location: ../match_detail.php?id=$matchId");
exit;