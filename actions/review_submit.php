<?php
require_once '../config/database.php';

if (!isset($_SESSION['team_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php');
    exit;
}

$reviewerId = $_SESSION['team_id'];
$matchId    = (int)$_POST['match_id'];
$reviewedId = (int)$_POST['reviewed_team_id'];
$isPresent  = (int)$_POST['is_present'] === 1 ? 1 : 0;
$rating     = max(1, min(5, (int)$_POST['rating']));
$comment    = trim($_POST['comment']);

// Validasi keterlibatan kedua tim pada match yang sudah ACCEPTED
$checkMatch = $pdo->prepare("
    SELECT m.id 
    FROM matches m
    JOIN match_requests mr ON mr.match_id = m.id AND mr.status = 'ACCEPTED'
    WHERE m.id = ? 
      AND ((m.host_team_id = ? AND mr.challenger_team_id = ?) 
        OR (m.host_team_id = ? AND mr.challenger_team_id = ?))
");
$checkMatch->execute([$matchId, $reviewerId, $reviewedId, $reviewedId, $reviewerId]);

if (!$checkMatch->fetch()) {
    $_SESSION['error'] = "Kamu tidak memiliki akses untuk mengulas pertandingan ini.";
    header('Location: ../dashboard.php?tab=agreed');
    exit;
}

// Cek agar tidak mengirim ulasan ganda untuk pertandingan yang sama
$dupCheck = $pdo->prepare("SELECT id FROM reviews WHERE match_id = ? AND reviewer_team_id = ?");
$dupCheck->execute([$matchId, $reviewerId]);
if ($dupCheck->fetch()) {
    $_SESSION['error'] = "Ulasan untuk pertandingan ini sudah pernah dikirim.";
    header('Location: ../dashboard.php?tab=agreed');
    exit;
}

// 1. Simpan ulasan baru
$ins = $pdo->prepare("INSERT INTO reviews (match_id, reviewer_team_id, reviewed_team_id, is_present, rating, comment) VALUES (?, ?, ?, ?, ?, ?)");
$ins->execute([$matchId, $reviewerId, $reviewedId, $isPresent, $rating, $comment]);

// 2. Hitung ulang metrik reputasi tim yang diulas
$teamStmt = $pdo->prepare("SELECT fair_play_score, total_matches, attended_matches FROM teams WHERE id = ?");
$teamStmt->execute([$reviewedId]);
$targetTeam = $teamStmt->fetch();

if ($targetTeam) {
    $newTotal    = $targetTeam['total_matches'] + 1;
    $newAttended = $targetTeam['attended_matches'] + $isPresent;

    // Hitung rata-rata tertimbang agar skor awal/historis tetap terakumulasi akurat
    $oldSum   = $targetTeam['fair_play_score'] * $targetTeam['total_matches'];
    $newScore = round(($oldSum + $rating) / $newTotal, 1);

    $upd = $pdo->prepare("UPDATE teams SET fair_play_score = ?, total_matches = ?, attended_matches = ? WHERE id = ?");
    $upd->execute([$newScore, $newTotal, $newAttended, $reviewedId]);
}

// 3. Tandai status match menjadi COMPLETED
$pdo->prepare("UPDATE matches SET status = 'COMPLETED' WHERE id = ?")->execute([$matchId]);

$_SESSION['success'] = "Terima kasih! Ulasan dan kehadiran lawan berhasil dicatat.";
header('Location: ../dashboard.php?tab=agreed');
exit;