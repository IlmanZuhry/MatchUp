<?php
require_once '../config/database.php';

if (!isset($_SESSION['team_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php');
    exit;
}

$matchId       = (int)$_POST['match_id'];
$teamId        = $_SESSION['team_id'];
$category      = $_POST['category'];
$sport         = trim($_POST['sport']);
$bookingStatus = trim($_POST['booking_status']);
$venueName     = trim($_POST['venue_name']);
$venueAddress  = trim($_POST['venue_address']);
$matchDate     = $_POST['match_date'];
$startTime     = $_POST['start_time'];
$totalCost     = (int)$_POST['total_cost'];
$costScheme    = $_POST['cost_scheme'];

if ($costScheme === 'Gratis') {
    $totalCost = 0;
}

$stmt = $pdo->prepare("
    UPDATE matches 
    SET category = ?, sport = ?, booking_status = ?, venue_name = ?, venue_address = ?, match_date = ?, start_time = ?, total_cost = ?, cost_scheme = ?
    WHERE id = ? AND host_team_id = ? AND status = 'OPEN'
");
$stmt->execute([$category, $sport, $bookingStatus, $venueName, $venueAddress, $matchDate, $startTime, $totalCost, $costScheme, $matchId, $teamId]);

$_SESSION['success'] = "Perubahan jadwal tantangan berhasil disimpan!";
header('Location: ../dashboard.php?tab=my_matches');
exit;