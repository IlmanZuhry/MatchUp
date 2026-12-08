<?php
require_once '../config/database.php';

if (!isset($_SESSION['team_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php');
    exit;
}

$requestId = (int)$_POST['request_id'];
$action    = $_POST['action'] === 'ACCEPTED' ? 'ACCEPTED' : 'REJECTED';
$teamId    = $_SESSION['team_id'];

// Pastikan request ini milik jadwal tim yang sedang login
$stmt = $pdo->prepare("
    SELECT mr.id, mr.match_id 
    FROM match_requests mr 
    JOIN matches m ON mr.match_id = m.id 
    WHERE mr.id = ? AND m.host_team_id = ?
");
$stmt->execute([$requestId, $teamId]);
$req = $stmt->fetch();

if (!$req) {
    $_SESSION['error'] = "Akses tidak valid.";
    header('Location: ../dashboard.php');
    exit;
}

if ($action === 'ACCEPTED') {
    $pdo->prepare("UPDATE match_requests SET status = 'ACCEPTED' WHERE id = ?")->execute([$requestId]);
    $pdo->prepare("UPDATE match_requests SET status = 'REJECTED' WHERE match_id = ? AND id != ?")->execute([$req['match_id'], $requestId]);
    $pdo->prepare("UPDATE matches SET status = 'BOOKED' WHERE id = ?")->execute([$req['match_id']]);

    $_SESSION['success'] = "Tantangan diterima! Silakan hubungi kapten lawan melalui WhatsApp di tab Disepakati.";
    header('Location: ../dashboard.php?tab=agreed');
    exit;
} else {
    $pdo->prepare("UPDATE match_requests SET status = 'REJECTED' WHERE id = ?")->execute([$requestId]);
    $_SESSION['success'] = "Pengajuan sparring telah ditolak.";
    header('Location: ../dashboard.php?tab=requests');
    exit;
}