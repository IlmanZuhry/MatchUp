<?php
require_once '../config/database.php';

if (!isset($_SESSION['team_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php');
    exit;
}

$matchId = (int)$_POST['match_id'];
$teamId  = $_SESSION['team_id'];

$stmt = $pdo->prepare("DELETE FROM matches WHERE id = ? AND host_team_id = ? AND status = 'OPEN'");
$stmt->execute([$matchId, $teamId]);

if ($stmt->rowCount() > 0) {
    $_SESSION['success'] = "Jadwal tantangan berhasil dihapus.";
} else {
    $_SESSION['error'] = "Jadwal tidak dapat dihapus (sudah disepakati atau bukan milik timmu).";
}

header('Location: ../dashboard.php?tab=my_matches');
exit;