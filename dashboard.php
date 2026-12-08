<?php
require_once 'config/database.php';

if (!isset($_SESSION['team_id'])) {
    header('Location: auth.php');
    exit;
}

$teamId = $_SESSION['team_id'];
$tab = $_GET['tab'] ?? 'requests'; // Default ke 'requests' agar langsung terlihat jika ada penantang

// Ambil info tim yang sedang login
$stmtTeam = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
$stmtTeam->execute([$teamId]);
$team = $stmtTeam->fetch();

// 1. Data Permintaan Masuk (untuk jadwal yang dibuat oleh tim ini & masih PENDING)
$stmtReq = $pdo->prepare("
    SELECT mr.*, m.sport, m.match_date, m.start_time, m.venue_name, 
           t.id AS challenger_id, t.team_name AS challenger_name, t.fair_play_score, t.total_matches, t.attended_matches, t.skill_level AS challenger_level
    FROM match_requests mr
    JOIN matches m ON mr.match_id = m.id
    JOIN teams t ON mr.challenger_team_id = t.id
    WHERE m.host_team_id = ? AND mr.status = 'PENDING' AND m.status = 'OPEN'
    ORDER BY mr.created_at DESC
");
$stmtReq->execute([$teamId]);
$incomingRequests = $stmtReq->fetchAll();

// 2. Data Jadwal Saya (semua tantangan yang dibuat oleh tim ini)
$stmtMyMatches = $pdo->prepare("
    SELECT m.*, 
           (SELECT COUNT(*) FROM match_requests WHERE match_id = m.id AND status = 'PENDING') AS pending_count
    FROM matches m
    WHERE m.host_team_id = ?
    ORDER BY m.match_date DESC, m.start_time DESC
");
$stmtMyMatches->execute([$teamId]);
$myMatches = $stmtMyMatches->fetchAll();

// 3. Data Pertandingan Disepakati (baik sebagai Host maupun Challenger yang sudah ACCEPTED)
$stmtAgreed = $pdo->prepare("
    SELECT m.*, mr.id AS request_id,
           host.id AS host_id, host.team_name AS host_name, host.whatsapp AS host_wa,
           chal.id AS chal_id, chal.team_name AS chal_name, chal.whatsapp AS chal_wa,
           (SELECT COUNT(*) FROM reviews r WHERE r.match_id = m.id AND r.reviewer_team_id = ?) AS already_reviewed
    FROM matches m
    JOIN match_requests mr ON mr.match_id = m.id AND mr.status = 'ACCEPTED'
    JOIN teams host ON m.host_team_id = host.id
    JOIN teams chal ON mr.challenger_team_id = chal.id
    WHERE m.host_team_id = ? OR mr.challenger_team_id = ?
    ORDER BY m.match_date DESC, m.start_time DESC
");
$stmtAgreed->execute([$teamId, $teamId, $teamId]);
$agreedMatches = $stmtAgreed->fetchAll();

function formatTanggalSingkat($tanggal) {
    $hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($tanggal);
    return $hari[date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)];
}

$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

include 'includes/header.php';
?>

<!-- Header Blok Hijau Gelap -->
<section class="bg-forest text-white pt-5 pb-10">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
                <?= htmlspecialchars($team['team_name']) ?>
            </h1>
            <p class="text-gray-300 text-sm mt-1">
                <?= htmlspecialchars($team['sport']) ?> · <?= htmlspecialchars($team['city']) ?> · <?= htmlspecialchars($team['skill_level']) ?>
            </p>
        </div>
        <a href="team_profile.php?id=<?= $team['id'] ?>" class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/15 border border-white/15 text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition self-start">
            ★ <?= number_format($team['fair_play_score'], 1) ?> · Lihat Profil Reputasi →
        </a>
    </div>
</section>

<!-- Main Dashboard -->
<main class="flex-grow max-w-5xl w-full mx-auto px-4 sm:px-6 py-8">

    <?php if ($success): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3 rounded-xl mb-6">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 rounded-xl mb-6">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Tab Pills (Persis Desain Halaman 4 PDF) -->
    <div class="flex flex-wrap items-center gap-2.5 mb-7">
        <a href="dashboard.php?tab=my_matches"
           class="px-5 py-2.5 rounded-full text-sm font-bold border transition <?= $tab === 'my_matches' ? 'bg-forest text-white border-forest' : 'bg-white text-gray-800 border-gray-300 hover:bg-gray-50' ?>">
            Jadwal saya (<?= count($myMatches) ?>)
        </a>

        <a href="dashboard.php?tab=requests"
           class="px-5 py-2.5 rounded-full text-sm font-bold border transition inline-flex items-center gap-2 <?= $tab === 'requests' ? 'bg-forest text-white border-forest' : 'bg-white text-gray-800 border-gray-300 hover:bg-gray-50' ?>">
            <span>Permintaan masuk</span>
            <?php if (count($incomingRequests) > 0): ?>
                <span class="px-2 py-0.5 text-xs rounded-full <?= $tab === 'requests' ? 'bg-limeaccent text-forest' : 'bg-forest text-white' ?>">
                    <?= count($incomingRequests) ?>
                </span>
            <?php endif; ?>
        </a>

        <a href="dashboard.php?tab=agreed"
           class="px-5 py-2.5 rounded-full text-sm font-bold border transition <?= $tab === 'agreed' ? 'bg-forest text-white border-forest' : 'bg-white text-gray-800 border-gray-300 hover:bg-gray-50' ?>">
            Disepakati (<?= count($agreedMatches) ?>)
        </a>
    </div>

    <!-- TAB 1: PERMINTAAN MASUK -->
    <?php if ($tab === 'requests'): ?>
        <?php if (empty($incomingRequests)): ?>
            <div class="bg-white border border-gray-200 rounded-2xl p-10 text-center">
                <p class="text-gray-500 text-sm">Belum ada pengajuan sparring baru yang masuk untuk jadwal timmu.</p>
                <a href="match_create.php" class="inline-block mt-4 bg-limeaccent text-forest font-bold text-xs px-5 py-2.5 rounded-xl">
                    + Buat Tantangan Baru
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($incomingRequests as $req): 
                    $attRate = getAttendanceRate($req['attended_matches'], $req['total_matches']);
                ?>
                <div>
                    <div class="text-xs font-medium text-gray-500 mb-2">
                        Untuk jadwal <?= formatTanggalSingkat($req['match_date']) ?> · <?= date('H.i', strtotime($req['start_time'])) ?> di <?= htmlspecialchars($req['venue_name']) ?>
                    </div>
                    <div class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <a href="team_profile.php?id=<?= $req['challenger_id'] ?>" class="text-lg font-extrabold text-forest underline hover:opacity-80">
                                <?= htmlspecialchars($req['challenger_name']) ?>
                            </a>
                            <div class="text-xs text-gray-600 mt-1">
                                ★ <?= number_format($req['fair_play_score'], 1) ?> · Hadir <?= $attRate ?>% · <?= htmlspecialchars($req['challenger_level']) ?>
                            </div>
                            <?php if (!empty($req['message'])): ?>
                                <p class="text-sm text-gray-800 mt-3 italic">
                                    “<?= htmlspecialchars($req['message']) ?>”
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="flex items-center gap-2.5 shrink-0">
                            <form action="actions/request_respond.php" method="POST">
                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                <input type="hidden" name="action" value="REJECTED">
                                <button type="submit" class="px-5 py-2.5 rounded-xl border border-gray-300 bg-white hover:bg-red-50 hover:text-red-700 hover:border-red-200 text-gray-800 font-bold text-xs transition">
                                    Tolak
                                </button>
                            </form>
                            <form action="actions/request_respond.php" method="POST">
                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                <input type="hidden" name="action" value="ACCEPTED">
                                <button type="submit" class="px-5 py-2.5 rounded-xl bg-forest hover:bg-opacity-90 text-white font-bold text-xs transition">
                                    Terima
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <!-- TAB 2: JADWAL SAYA -->
    <?php elseif ($tab === 'my_matches'): ?>
        <?php if (empty($myMatches)): ?>
            <div class="bg-white border border-gray-200 rounded-2xl p-10 text-center">
                <p class="text-gray-500 text-sm">Timmu belum pernah mempublikasikan jadwal tantangan.</p>
                <a href="match_create.php" class="inline-block mt-4 bg-limeaccent text-forest font-bold text-xs px-5 py-2.5 rounded-xl">
                    + Buat Tantangan Sekarang
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-3.5">
                <?php foreach ($myMatches as $m): ?>
                <div class="bg-white border border-gray-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1.5">
                            <span class="text-[11px] font-extrabold px-2.5 py-0.5 rounded uppercase <?= $m['status'] === 'OPEN' ? 'bg-emerald-100 text-emerald-900' : 'bg-gray-200 text-gray-700' ?>">
                                <?= $m['status'] ?>
                            </span>
                            <span class="text-xs font-semibold text-gray-500"><?= htmlspecialchars($m['sport']) ?></span>
                        </div>
                        <div class="font-extrabold text-base text-gray-900">
                            <?= formatTanggalSingkat($m['match_date']) ?> · <?= date('H.i', strtotime($m['start_time'])) ?> WIB — <?= htmlspecialchars($m['venue_name']) ?>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            Skema: <?= htmlspecialchars($m['cost_scheme']) ?> <?= $m['total_cost'] > 0 ? '(' . formatRupiah($m['total_cost']) . ')' : '' ?>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <?php if ($m['pending_count'] > 0 && $m['status'] === 'OPEN'): ?>
                            <a href="dashboard.php?tab=requests" class="text-xs font-bold bg-limeaccent text-forest px-3.5 py-2 rounded-xl">
                                <?= $m['pending_count'] ?> Penantang Baru
                            </a>
                        <?php endif; ?>
                        <a href="match_detail.php?id=<?= $m['id'] ?>" class="text-xs font-bold border border-gray-300 px-3.5 py-2 rounded-xl hover:bg-gray-50">
                            Detail
                        </a>
                        <?php if ($m['status'] === 'OPEN'): ?>
                            <a href="match_edit.php?id=<?= $m['id'] ?>" class="text-xs font-bold border border-gray-300 px-3.5 py-2 rounded-xl hover:bg-gray-50">
                                Edit
                            </a>
                            <form action="actions/match_delete.php" method="POST" onsubmit="return confirm('Hapus jadwal tantangan ini?');">
                                <input type="hidden" name="match_id" value="<?= $m['id'] ?>">
                                <button type="submit" class="text-xs font-bold border border-red-200 bg-red-50 text-red-700 px-3.5 py-2 rounded-xl hover:bg-red-100">
                                    Hapus
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <!-- TAB 3: DISEPAKATI -->
    <?php elseif ($tab === 'agreed'): ?>
        <?php if (empty($agreedMatches)): ?>
            <div class="bg-white border border-gray-200 rounded-2xl p-10 text-center">
                <p class="text-gray-500 text-sm">Belum ada jadwal sparring yang disepakati.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($agreedMatches as $ag): 
                    $isHost = ($ag['host_id'] == $teamId);
                    $opponentId   = $isHost ? $ag['chal_id'] : $ag['host_id'];
                    $opponentName = $isHost ? $ag['chal_name'] : $ag['host_name'];
                    $opponentWa   = $isHost ? $ag['chal_wa'] : $ag['host_wa'];
                    $waText = urlencode("Halo kapten $opponentName, kami dari {$team['team_name']} (MatchUp). Konfirmasi sparring {$ag['sport']} pada " . formatTanggalSingkat($ag['match_date']) . " jam " . date('H.i', strtotime($ag['start_time'])) . " di {$ag['venue_name']}.");
                ?>
                <div class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-bold text-emerald-700 uppercase tracking-wide mb-1">
                            ✓ Sparring Terjadwal
                        </div>
                        <h3 class="text-lg font-extrabold text-gray-900">
                            vs <a href="team_profile.php?id=<?= $opponentId ?>" class="underline hover:text-forest"><?= htmlspecialchars($opponentName) ?></a>
                        </h3>
                        <p class="text-sm text-gray-600 mt-1">
                            <?= htmlspecialchars($ag['sport']) ?> · <?= formatTanggalSingkat($ag['match_date']) ?> · <?= date('H.i', strtotime($ag['start_time'])) ?> WIB · <?= htmlspecialchars($ag['venue_name']) ?>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Tombol WhatsApp Otomatis -->
                        <a href="https://wa.me/<?= $opponentWa ?>?text=<?= $waText ?>" target="_blank"
                           class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition">
                            Chat WhatsApp Kapten
                        </a>

                        <!-- Tombol Beri Ulasan -->
                        <?php if (!$ag['already_reviewed']): ?>
                            <button type="button" onclick="openReviewModal(<?= $ag['id'] ?>, <?= $opponentId ?>, '<?= htmlspecialchars(addslashes($opponentName)) ?>')"
                                class="bg-forest hover:bg-opacity-90 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition">
                                Beri Ulasan & Kehadiran
                            </button>
                        <?php else: ?>
                            <span class="text-xs font-semibold text-gray-400 px-3 py-2 bg-surface rounded-xl border border-gray-200">
                                Ulasan Terkirim
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<!-- Modal Form Ulasan Pasca-Pertandingan -->
<div id="reviewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 px-4">
    <div class="bg-white border border-gray-200 rounded-2xl max-w-md w-full p-6 shadow-xl">
        <h3 class="text-lg font-extrabold text-gray-900">Ulasan untuk <span id="reviewTargetName"></span></h3>
        <p class="text-xs text-gray-500 mt-1">Penilaianmu menentukan skor Fair Play dan persentase kehadiran tim lawan.</p>

        <form action="actions/review_submit.php" method="POST" class="mt-4 space-y-4">
            <input type="hidden" name="match_id" id="reviewMatchId">
            <input type="hidden" name="reviewed_team_id" id="reviewTargetId">

            <div>
                <label class="block text-xs font-bold text-gray-800 mb-1.5">Apakah tim lawan hadir bertanding?</label>
                <select name="is_present" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm bg-white">
                    <option value="1">Ya, hadir tepat waktu / sesuai kesepakatan</option>
                    <option value="0">Tidak hadir tanpa kabar (WO / Ghosting)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-800 mb-1.5">Skor Fair Play (1 - 5)</label>
                <select name="rating" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm bg-white">
                    <option value="5">★★★★★ (5 - Sangat Sportif & Bersih)</option>
                    <option value="4">★★★★☆ (4 - Baik & Kooperatif)</option>
                    <option value="3">★★★☆☆ (3 - Cukup)</option>
                    <option value="2">★★☆☆☆ (2 - Kurang Sportif)</option>
                    <option value="1">★☆☆☆☆ (1 - Sangat Buruk / Tidak Hadir)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-800 mb-1.5">Komentar singkat</label>
                <textarea name="comment" rows="2" required placeholder="Contoh: Datang tepat waktu, mainnya bersih."
                    class="w-full px-3.5 py-2 border border-gray-300 rounded-xl text-sm"></textarea>
            </div>

            <div class="flex justify-end gap-2.5 pt-2">
                <button type="button" onclick="closeReviewModal()" class="px-4 py-2 rounded-xl border border-gray-300 text-xs font-bold text-gray-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-limeaccent text-forest text-xs font-extrabold">Kirim Ulasan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openReviewModal(matchId, targetId, targetName) {
    document.getElementById('reviewMatchId').value = matchId;
    document.getElementById('reviewTargetId').value = targetId;
    document.getElementById('reviewTargetName').innerText = targetName;
    const m = document.getElementById('reviewModal');
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function closeReviewModal() {
    const m = document.getElementById('reviewModal');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
</script>

<?php include 'includes/footer.php'; ?>