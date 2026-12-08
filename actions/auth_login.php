<?php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../auth.php?tab=login');
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    $_SESSION['error'] = "Email dan kata sandi wajib diisi.";
    header('Location: ../auth.php?tab=login');
    exit;
}

$stmt = $pdo->prepare("SELECT id, team_name, password FROM teams WHERE email = ?");
$stmt->execute([$email]);
$team = $stmt->fetch();

if ($team && password_verify($password, $team['password'])) {
    session_regenerate_id(true);
    $_SESSION['team_id']   = (int)$team['id'];
    $_SESSION['team_name'] = $team['team_name'];
    header('Location: ../dashboard.php');
    exit;
} else {
    $_SESSION['error'] = "Email atau kata sandi salah.";
    header('Location: ../auth.php?tab=login');
    exit;
}