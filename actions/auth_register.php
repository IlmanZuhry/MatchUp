<?php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $captain_name = trim($_POST['captain_name']);
    $team_name    = trim($_POST['team_name']);
    $email        = trim($_POST['email']);
    $password     = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $category     = $_POST['category'];
    $sport        = trim($_POST['sport']);
    $city         = trim($_POST['city']);
    $skill_level  = $_POST['skill_level'];

    // Normalisasi nomor WA ke format 628xxx
    $wa = preg_replace('/[^0-9]/', '', $_POST['whatsapp']);
    if (str_starts_with($wa, '0')) {
        $wa = '62' . substr($wa, 1);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO teams (captain_name, email, password, team_name, category, sport, city, skill_level, whatsapp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$captain_name, $email, $password, $team_name, $category, $sport, $city, $skill_level, $wa]);

        $_SESSION['team_id']   = $pdo->lastInsertId();
        $_SESSION['team_name'] = $team_name;
        header('Location: ../dashboard.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Email sudah terdaftar atau terjadi kesalahan input.";
        header('Location: ../auth.php?tab=register');
        exit;
    }
}