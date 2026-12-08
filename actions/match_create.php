<?php
require_once '../config/database.php';

if (!isset($_SESSION['team_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../auth.php');
    exit;
}

$hostTeamId    = $_SESSION['team_id'];
$category      = $_POST['category'];
$sport         = trim($_POST['sport']);
$bookingStatus = trim($_POST['booking_status']);
$venueName     = trim($_POST['venue_name']);
$venueAddress  = trim($_POST['venue_address']);
$city          = trim($_POST['city']);
$matchDate     = $_POST['match_date'];
$startTime     = $_POST['start_time'];
$skillLevel    = $_POST['skill_level'];
$totalCost     = (int)$_POST['total_cost'];
$costScheme    = $_POST['cost_scheme'];

if ($costScheme === 'Gratis') {
    $totalCost = 0;
}

$stmt = $pdo->prepare("INSERT INTO matches (host_team_id, category, sport, skill_level, booking_status, venue_name, venue_address, city, match_date, start_time, total_cost, cost_scheme) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$hostTeamId, $category, $sport, $skillLevel, $bookingStatus, $venueName, $venueAddress, $city, $matchDate, $startTime, $totalCost, $costScheme]);

$_SESSION['success'] = "Tantangan sparring berhasil dipublikasikan!";
header('Location: ../dashboard.php');
exit;