<?php
require_once 'config/database.php';

$matchId = (int)($_GET['id'] ?? 0);
if (!$matchId) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT m.*, t.team_name, t.fair_play_score, t.total_matches, t.attended_matches 
                       FROM matches m 
                       JOIN teams t ON m.host_team_id = t.id 
                       WHERE m.id = ?");
$stmt->execute([$matchId]);
$match = $stmt->fetch();

if (!$match) {
    header('Location: index.php');
    exit;
}

$existingRequest = null;
if (isset($_SESSION['team_id'])) {
    $reqStmt = $pdo->prepare("SELECT * FROM match_requests WHERE match_id = ? AND challenger_team_id = ?");
    $reqStmt->execute([$matchId, $_SESSION['team_id']]);
    $existingRequest = $reqStmt->fetch();
}

function formatTanggalLengkap($tanggal) {
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ts = strtotime($tanggal);
    return $hari[date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

$attendanceRate = getAttendanceRate($match['attended_matches'], $match['total_matches']);
$isOwner = isset($_SESSION['team_id']) && $_SESSION['team_id'] == $match['host_team_id'];

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

include 'includes/header.php';
?>

<!-- Header Blok Hijau Gelap -->
<section class="bg-forest text-white pt-4 pb-10">
    <div class="max-w-5xl mx-auto px-4 sm:px-6">
        <a href="index.php" class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-300 hover:text-white mb-4 transition">
            ← Kembali ke daftar
        </a>

        <div class="flex items-center gap-2.5 mb-2">
            <span class="bg-limeaccent text-forest text-[11px] font-extrabold px-2.5 py-0.5 rounded uppercase tracking-wide">
                <?= htmlspecialchars($match['status']) ?>
            </span>
            <span class="text-sm font-medium text-gray-300">
                <?= htmlspecialchars($match['sport']) ?> · <?= htmlspecialchars($match['skill_level']) ?>
            </span>
        </div>

        <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
            <?= htmlspecialchars($match['team_name']) ?> mencari lawan
        </h1>
        <p class="text-gray-300 text-sm mt-1.5">
            <?= formatTanggalLengkap($match['match_date']) ?> · <?= date('H.i', strtotime($match['start_time'])) ?> WIB
        </p>
    </div>
</section>

<!-- Konten Utama -->
<main class="flex-grow max-w-5xl w-full mx-auto px-4 sm:px-6 py-8">

    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 rounded-xl mb-5">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3 rounded-xl mb-5">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <!-- Kolom Kiri -->
        <div class="space-y-5">
            <div class="bg-white border border-gray-200 rounded-2xl p-6">
                <div class="text-xs font-semibold text-gray-500 mb-1">Pembuat tantangan</div>
                <h2 class="text-xl font-extrabold text-gray-900 mb-4">
                    <?= htmlspecialchars($match['team_name']) ?>
                </h2>

                <div class="grid grid-cols-3 gap-2 bg-surface p-3.5 rounded-xl border border-gray-100 text-center mb-4">
                    <div>
                        <div class="font-extrabold text-base text-gray-900">★ <?= number_format($match['fair_play_score'], 1) ?></div>
                        <div class="text-[11px] text-gray-500 mt-0.5">Fair Play</div>
                    </div>
                    <div class="border-x border-gray-200">
                        <div class="font-extrabold text-base text-gray-900"><?= $attendanceRate ?>%</div>
                        <div class="text-[11px] text-gray-500 mt-0.5">Kehadiran</div>
                    </div>
                    <div>
                        <div class="font-extrabold text-base text-gray-900"><?= $match['total_matches'] ?></div>
                        <div class="text-[11px] text-gray-500 mt-0.5">Main</div>
                    </div>
                </div>

                <a href="team_profile.php?id=<?= $match['host_team_id'] ?>" class="text-sm font-bold text-forest hover:underline inline-flex items-center gap-1">
                    Lihat profil & ulasan →
                </a>
            </div>

            <div class="bg-white border border-gray-200 rounded-2xl p-6">
                <div class="text-xs font-semibold text-gray-500 mb-1">
                    <?= $match['category'] === 'Esport' ? 'Platform / Room' : 'Lokasi lapangan' ?>
                </div>
                <h3 class="text-lg font-extrabold text-gray-900">
                    <?= htmlspecialchars($match['venue_name']) ?>
                </h3>
                <p class="text-sm text-gray-600 mt-1">
                    <?= htmlspecialchars($match['venue_address']) ?>
                </p>

                <div class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-lg">
                    ✓ <?= htmlspecialchars($match['booking_status']) ?>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan -->
        <div class="space-y-5">
            <div class="bg-white border border-gray-200 rounded-2xl p-6">
                <div class="text-xs font-semibold text-gray-500 mb-3">
                    <?= $match['cost_scheme'] === 'Gratis' ? 'Biaya pertandingan' : 'Patungan biaya (' . htmlspecialchars($match['cost_scheme']) . ')' ?>
                </div>

                <?php if ($match['cost_scheme'] === 'Gratis' || $match['total_cost'] == 0): ?>
                    <div class="text-2xl font-extrabold text-gray-900 mb-2">Gratis</div>
                    <p class="text-xs text-gray-500">Tidak ada biaya sewa lapangan atau pendaftaran untuk pertandingan ini.</p>
                <?php elseif ($match['cost_scheme'] === 'Loser Pays'): ?>
                    <div class="space-y-2.5 text-sm border-b border-gray-100 pb-3.5 mb-3.5">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Total sewa lapangan</span>
                            <span class="font-bold text-gray-900"><?= formatRupiah($match['total_cost']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Jika timmu menang</span>
                            <span class="font-bold text-emerald-700">Rp0</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Jika timmu kalah</span>
                            <span class="font-bold text-gray-900"><?= formatRupiah($match['total_cost']) ?></span>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Dibayar langsung antar-kapten di lokasi. MatchUp tidak memproses pembayaran.
                    </p>
                <?php else: ?>
                    <div class="space-y-2.5 text-sm border-b border-gray-100 pb-3.5 mb-3.5">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Total sewa</span>
                            <span class="font-bold text-gray-900"><?= formatRupiah($match['total_cost']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600"><?= htmlspecialchars($match['team_name']) ?></span>
                            <span class="font-bold text-gray-900"><?= formatRupiah($match['total_cost'] / 2) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Tim kamu</span>
                            <span class="font-bold text-gray-900"><?= formatRupiah($match['total_cost'] / 2) ?></span>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Dibayar langsung antar-kapten. MatchUp tidak memproses pembayaran.
                    </p>
                <?php endif; ?>
            </div>

            <div class="bg-white border border-gray-200 rounded-2xl p-6">
                <?php if ($isOwner): ?>
                    <div class="space-y-3">
                        <p class="text-xs font-semibold text-gray-500 text-center">
                            Ini adalah jadwal tantangan yang dibuat oleh timmu.
                        </p>
                        <a href="dashboard.php?tab=requests" class="block text-center w-full bg-forest hover:bg-opacity-90 text-white font-bold py-3 rounded-xl text-sm transition">
                            Kelola Penantang di Dashboard
                        </a>
                        <?php if ($match['status'] === 'OPEN'): ?>
                            <div class="grid grid-cols-2 gap-2.5 pt-1">
                                <a href="match_edit.php?id=<?= $match['id'] ?>" class="text-center py-2.5 rounded-xl border border-gray-300 hover:bg-gray-50 text-gray-800 font-bold text-xs transition">
                                    Edit Jadwal
                                </a>
                               <?php if ($match['status'] === 'OPEN'): ?>
                            <div class="grid grid-cols-2 gap-2.5 pt-1">
                                <a href="match_edit.php?id=<?= $match['id'] ?>" class="text-center py-2.5 rounded-xl border border-gray-300 hover:bg-gray-50 text-gray-800 font-bold text-xs transition">
                                    Edit Jadwal
                                </a>
                                <button type="button"
                                    onclick="openDeleteModal(<?= $match['id'] ?>, '<?= htmlspecialchars(addslashes($match['sport'] . ' - ' . $match['venue_name'])) ?>')"
                                    class="w-full py-2.5 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 font-bold text-xs transition">
                                    Hapus Jadwal
                                </button>
                            </div>
                        <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php elseif (!isset($_SESSION['team_id'])): ?>
                    <div class="text-center py-2">
                        <p class="text-sm text-gray-600 mb-4">Masuk dengan akun kapten tim untuk mengajukan sparring pada jadwal ini.</p>
                        <a href="auth.php" class="inline-block w-full bg-limeaccent text-forest font-bold py-3 rounded-xl text-sm">
                            Masuk untuk Ajukan Sparring
                        </a>
                    </div>
                <?php elseif ($existingRequest): ?>
                    <div class="bg-surface border border-gray-200 rounded-xl p-4 text-center">
                        <div class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Status Pengajuan Timmu</div>
                        <div class="text-base font-extrabold text-forest">
                            <?= $existingRequest['status'] === 'PENDING' ? 'Menunggu Konfirmasi Kapten' : ($existingRequest['status'] === 'ACCEPTED' ? 'Tantangan Diterima!' : 'Pengajuan Ditolak') ?>
                        </div>
                        <a href="dashboard.php" class="inline-block mt-3 text-xs font-bold text-forest underline">
                            Cek di Dashboard →
                        </a>
                    </div>
                <?php elseif ($match['status'] !== 'OPEN'): ?>
                    <div class="text-center text-sm font-semibold text-gray-500 py-3">
                        Jadwal sparring ini sudah mendapatkan lawan.
                    </div>
                <?php else: ?>
                    <form action="actions/request_send.php" method="POST" class="space-y-4">
                        <input type="hidden" name="match_id" value="<?= $match['id'] ?>">
                        <div>
                            <label class="block text-xs font-bold text-gray-800 mb-1.5">
                                Pesan untuk kapten (opsional)
                            </label>
                            <textarea name="message" rows="3" placeholder="Contoh: Kami 7 orang, siap datang 18.30."
                                class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest"></textarea>
                        </div>
                        <button type="submit" class="w-full bg-limeaccent hover:brightness-95 text-forest font-extrabold py-3.5 rounded-xl text-sm transition shadow-sm">
                            Ajukan Sparring
                        </button>
                        <p class="text-[11px] text-gray-500 text-center">
                            Tombol WhatsApp kapten muncul setelah pengajuan diterima.
                        </p>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>