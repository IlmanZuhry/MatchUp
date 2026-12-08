<?php
require_once 'config/database.php';

$teamId = (int)($_GET['id'] ?? ($_SESSION['team_id'] ?? 0));
if (!$teamId) {
    header('Location: index.php');
    exit;
}

// Ambil profil tim
$stmt = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
$stmt->execute([$teamId]);
$team = $stmt->fetch();

if (!$team) {
    header('Location: index.php');
    exit;
}

// Ambil daftar ulasan yang diterima tim ini
$revStmt = $pdo->prepare("
    SELECT r.*, t.team_name AS reviewer_name 
    FROM reviews r 
    JOIN teams t ON r.reviewer_team_id = t.id 
    WHERE r.reviewed_team_id = ? 
    ORDER BY r.created_at DESC
");
$revStmt->execute([$teamId]);
$reviews = $revStmt->fetchAll();

$attendanceRate = getAttendanceRate($team['attended_matches'], $team['total_matches']);

function formatTanggalUlasan($datetime) {
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($datetime);
    return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

include 'includes/header.php';
?>

<!-- Header Blok Hijau Gelap -->
<section class="bg-forest text-white pt-6 pb-10">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
        <a href="javascript:history.back()" class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-300 hover:text-white mb-4 transition">
            ← Kembali
        </a>

        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
                <?= htmlspecialchars($team['team_name']) ?>
            </h1>
            <?php if (isset($_SESSION['team_id']) && (int)$_SESSION['team_id'] === (int)$team['id']): ?>
                <span class="bg-limeaccent text-forest text-[11px] font-extrabold px-2.5 py-0.5 rounded-full">
                    Tim Kamu
                </span>
            <?php else: ?>
                <span class="bg-white/10 text-gray-200 text-[11px] font-semibold px-2.5 py-0.5 rounded-full border border-white/15">
                    Profil Publik Lawan
                </span>
            <?php endif; ?>
        </div>

        <p class="text-gray-300 text-sm mt-1.5">
            <?= htmlspecialchars($team['sport']) ?> · <?= htmlspecialchars($team['city']) ?> · <?= htmlspecialchars($team['skill_level']) ?>
        </p>
    </div>
</section>

<!-- Main Konten Profil & Reputasi -->
<main class="flex-grow max-w-4xl w-full mx-auto px-4 sm:px-6 py-8">

    <!-- 3 Kartu Statistik Reputasi (Persis Halaman 5 PDF) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <!-- Kartu 1: Skor Fair Play (Hijau Gelap + Bintang Lime) -->
        <div class="bg-forest text-white rounded-2xl p-6 flex flex-col justify-between shadow-sm">
            <div class="text-xs font-medium text-gray-300 mb-3">Skor Fair Play</div>
            <div class="flex items-center gap-2.5">
                <span class="text-limeaccent text-3xl leading-none">★</span>
                <span class="text-4xl font-extrabold tracking-tight"><?= number_format($team['fair_play_score'], 1) ?></span>
            </div>
        </div>

        <!-- Kartu 2: Kehadiran -->
        <div class="bg-white border border-gray-200 rounded-2xl p-6 flex flex-col justify-between">
            <div class="text-xs font-medium text-gray-500 mb-3">Kehadiran</div>
            <div>
                <div class="text-4xl font-extrabold text-gray-900 tracking-tight"><?= $attendanceRate ?>%</div>
                <div class="text-xs text-gray-500 mt-1.5">
                    Hadir <?= $team['attended_matches'] ?> dari <?= $team['total_matches'] ?> jadwal
                </div>
            </div>
        </div>

        <!-- Kartu 3: Pertandingan -->
        <div class="bg-white border border-gray-200 rounded-2xl p-6 flex flex-col justify-between">
            <div class="text-xs font-medium text-gray-500 mb-3">Pertandingan</div>
            <div>
                <div class="text-4xl font-extrabold text-gray-900 tracking-tight"><?= $team['total_matches'] ?></div>
                <div class="text-xs text-gray-500 mt-1.5">
                    Jadwal yang sudah lewat
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Ulasan dari Lawan -->
    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-8">
        <h2 class="text-lg font-extrabold text-gray-900 mb-5">
            Ulasan dari lawan
        </h2>

        <?php if (empty($reviews)): ?>
            <div class="text-center py-8 text-sm text-gray-500 border-t border-gray-100">
                Belum ada ulasan tertulis dari tim lawan untuk <strong><?= htmlspecialchars($team['team_name']) ?></strong>.
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-100">
                <?php foreach ($reviews as $rev): 
                    $starsFilled = str_repeat('★', (int)$rev['rating']);
                    $starsEmpty  = str_repeat('☆', 5 - (int)$rev['rating']);
                ?>
                <div class="py-5 first:pt-2 last:pb-2">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <a href="team_profile.php?id=<?= $rev['reviewer_team_id'] ?>" class="font-bold text-sm text-gray-900 hover:underline">
                            <?= htmlspecialchars($rev['reviewer_name']) ?>
                        </a>
                        <span class="text-xs text-gray-400">
                            <?= formatTanggalUlasan($rev['created_at']) ?>
                        </span>
                    </div>

                    <!-- Bintang Rating -->
                    <div class="text-sm tracking-wider mb-2">
                        <span class="text-amber-500"><?= $starsFilled ?></span><span class="text-gray-300"><?= $starsEmpty ?></span>
                        <?php if (!$rev['is_present']): ?>
                            <span class="ml-2 text-[11px] font-bold bg-red-50 text-red-700 px-2 py-0.5 rounded">Tidak Hadir (WO)</span>
                        <?php endif; ?>
                    </div>

                    <p class="text-sm text-gray-700 leading-relaxed">
                        <?= htmlspecialchars($rev['comment']) ?>
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'includes/footer.php'; ?>