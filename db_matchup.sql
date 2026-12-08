-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Waktu pembuatan: 08 Des 2026 pada 08.06
-- Versi server: 8.4.3
-- Versi PHP: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `db_matchup`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `matches`
--

CREATE TABLE `matches` (
  `id` int NOT NULL,
  `host_team_id` int NOT NULL,
  `category` enum('Olahraga','Esport') DEFAULT 'Olahraga',
  `sport` varchar(50) NOT NULL,
  `skill_level` enum('Pemula','Menengah','Kompetitif') NOT NULL,
  `booking_status` varchar(50) NOT NULL,
  `venue_name` varchar(100) NOT NULL,
  `venue_address` text NOT NULL,
  `city` varchar(50) NOT NULL,
  `match_date` date NOT NULL,
  `start_time` time NOT NULL,
  `total_cost` int DEFAULT '0',
  `cost_scheme` enum('50:50','Loser Pays','Gratis') DEFAULT '50:50',
  `status` enum('OPEN','BOOKED','COMPLETED') DEFAULT 'OPEN',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `matches`
--

INSERT INTO `matches` (`id`, `host_team_id`, `category`, `sport`, `skill_level`, `booking_status`, `venue_name`, `venue_address`, `city`, `match_date`, `start_time`, `total_cost`, `cost_scheme`, `status`, `created_at`) VALUES
(1, 1, 'Olahraga', 'Futsal', 'Menengah', 'Sudah di-booking', 'GOR Cempaka', 'Jl. Contoh No. 12, Bandung', 'Bandung', '2026-12-12', '19:00:00', 200000, '50:50', 'OPEN', '2026-12-07 13:27:52'),
(2, 3, 'Esport', 'Mobile Legends', 'Kompetitif', 'Room Siap', 'Online Custom Room (BO3)', 'Discord / Lobby In-Game', 'Online', '2026-12-12', '20:00:00', 0, 'Gratis', 'OPEN', '2026-12-07 13:27:52');

-- --------------------------------------------------------

--
-- Struktur dari tabel `match_requests`
--

CREATE TABLE `match_requests` (
  `id` int NOT NULL,
  `match_id` int NOT NULL,
  `challenger_team_id` int NOT NULL,
  `message` text,
  `status` enum('PENDING','ACCEPTED','REJECTED') DEFAULT 'PENDING',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `match_requests`
--

INSERT INTO `match_requests` (`id`, `match_id`, `challenger_team_id`, `message`, `status`, `created_at`) VALUES
(1, 2, 1, '', 'PENDING', '2026-12-07 13:54:55');

-- --------------------------------------------------------

--
-- Struktur dari tabel `reviews`
--

CREATE TABLE `reviews` (
  `id` int NOT NULL,
  `match_id` int NOT NULL,
  `reviewer_team_id` int NOT NULL,
  `reviewed_team_id` int NOT NULL,
  `is_present` tinyint(1) DEFAULT '1',
  `rating` int NOT NULL,
  `comment` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `teams`
--

CREATE TABLE `teams` (
  `id` int NOT NULL,
  `captain_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `team_name` varchar(100) NOT NULL,
  `category` enum('Olahraga','Esport') DEFAULT 'Olahraga',
  `sport` varchar(50) NOT NULL,
  `city` varchar(50) NOT NULL,
  `skill_level` enum('Pemula','Menengah','Kompetitif') NOT NULL,
  `whatsapp` varchar(20) NOT NULL,
  `fair_play_score` decimal(2,1) DEFAULT '5.0',
  `total_matches` int DEFAULT '0',
  `attended_matches` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `teams`
--

INSERT INTO `teams` (`id`, `captain_name`, `email`, `password`, `team_name`, `category`, `sport`, `city`, `skill_level`, `whatsapp`, `fair_play_score`, `total_matches`, `attended_matches`, `created_at`) VALUES
(1, 'Andi Pratama', 'rajawali@matchup.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Rajawali FC', 'Olahraga', 'Futsal', 'Bandung', 'Menengah', '6281234567890', 4.7, 12, 11, '2026-12-07 13:27:52'),
(2, 'Budi Santoso', 'elang@matchup.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Elang Muda', 'Olahraga', 'Futsal', 'Bandung', 'Menengah', '6281298765432', 4.6, 20, 19, '2026-12-07 13:27:52'),
(3, 'Rizky Gaming', 'nusa@matchup.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nusa Esports', 'Esport', 'Mobile Legends', 'Online', 'Kompetitif', '6285611223344', 4.8, 15, 15, '2026-12-07 13:27:52');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `matches`
--
ALTER TABLE `matches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `host_team_id` (`host_team_id`);

--
-- Indeks untuk tabel `match_requests`
--
ALTER TABLE `match_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `match_id` (`match_id`),
  ADD KEY `challenger_team_id` (`challenger_team_id`);

--
-- Indeks untuk tabel `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `match_id` (`match_id`),
  ADD KEY `reviewer_team_id` (`reviewer_team_id`),
  ADD KEY `reviewed_team_id` (`reviewed_team_id`);

--
-- Indeks untuk tabel `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `matches`
--
ALTER TABLE `matches`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `match_requests`
--
ALTER TABLE `match_requests`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `teams`
--
ALTER TABLE `teams`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `matches`
--
ALTER TABLE `matches`
  ADD CONSTRAINT `matches_ibfk_1` FOREIGN KEY (`host_team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `match_requests`
--
ALTER TABLE `match_requests`
  ADD CONSTRAINT `match_requests_ibfk_1` FOREIGN KEY (`match_id`) REFERENCES `matches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `match_requests_ibfk_2` FOREIGN KEY (`challenger_team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`match_id`) REFERENCES `matches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`reviewer_team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`reviewed_team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
