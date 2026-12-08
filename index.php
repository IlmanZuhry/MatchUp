<?php
require_once 'config/database.php';

// Ambil parameter filter
$sport = $_GET['sport'] ?? '';
$date  = $_GET['date'] ?? '';
$city  = $_GET['city'] ?? '';

$query = "SELECT m.*, t.team_name, t.fair_play_score, t.total_matches, t.attended_matches 
          FROM matches m 
          JOIN teams t ON m.host_team_id = t.id 
          WHERE m.status = 'OPEN'";
$params = [];

if (!empty($sport)) {
    $query .= " AND m.sport = ?";
    $params[] = $sport;
}
if (!empty($date)) {
    $query .= " AND m.match_date = ?";
    $params[] = $date;
}
if (!empty($city)) {
    $query .= " AND m.city = ?";
    $params[] = $city;
}

$query .= " ORDER BY m.match_date ASC, m.start_time ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$matches = $stmt->fetchAll();

// Ambil daftar cabang & kota unik dari database untuk opsi dropdown
$sportsList = $pdo->query("SELECT DISTINCT sport FROM matches WHERE status = 'OPEN' ORDER BY sport ASC")->fetchAll(PDO::FETCH_COLUMN);
$citiesList = $pdo->query("SELECT DISTINCT city FROM matches WHERE status = 'OPEN' ORDER BY city ASC")->fetchAll(PDO::FETCH_COLUMN);

function formatTanggalIndo($tanggal) {
    $hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($tanggal);
    return $hari[date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)];
}

include 'includes/header.php';
?>

<!-- Hero Section Hijau Gelap -->
<section class="bg-forest text-white pt-6 pb-24">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <h1 class="text-3xl sm:text-4xl md:text-[42px] font-extrabold tracking-tight leading-tight">
            Cari lawan sparring minggu ini
        </h1>
        <p class="text-gray-300 mt-3 text-sm sm:text-base">
            Olahraga dan esport. Jadwal jelas, patungan jelas, reputasi tim terlihat.
        </p>
    </div>
</section>

<!-- Main Container dengan Filter Overlap -->
<main class="flex-grow max-w-6xl w-full mx-auto px-4 sm:px-6 -mt-14 pb-12">

    <!-- Filter Card (Melayang di batas blok hijau & abu-abu) -->
    <form method="GET" action="index.php" id="filterForm" class="bg-white p-5 sm:p-6 rounded-2xl border border-gray-200/80 shadow-sm mb-10">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Cabang / Game -->
            <div>
                <label class="block text-xs font-bold text-gray-800 mb-2">Cabang / game</label>
                <select name="sport" onchange="document.getElementById('filterForm').submit()"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm font-medium text-gray-800 bg-white focus:outline-none focus:border-forest">
                    <option value="">Semua</option>
                    <?php foreach ($sportsList as $sp): ?>
                        <option value="<?= htmlspecialchars($sp) ?>" <?= $sport === $sp ? 'selected' : '' ?>>
                            <?= htmlspecialchars($sp) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Tanggal Main -->
            <div>
                <label class="block text-xs font-bold text-gray-800 mb-2">Tanggal main</label>
                <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" onchange="document.getElementById('filterForm').submit()"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm font-medium text-gray-800 bg-white focus:outline-none focus:border-forest">
            </div>

            <!-- Kota / Area -->
            <div>
                <label class="block text-xs font-bold text-gray-800 mb-2">Kota / area</label>
                <select name="city" onchange="document.getElementById('filterForm').submit()"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm font-medium text-gray-800 bg-white focus:outline-none focus:border-forest">
                    <option value="">Semua</option>
                    <?php foreach ($citiesList as $ct): ?>
                        <option value="<?= htmlspecialchars($ct) ?>" <?= $city === $ct ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ct) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <?php if ($sport || $date || $city): ?>
            <div class="mt-3 pt-3 border-t border-gray-100 flex justify-end">
                <a href="index.php" class="text-xs font-semibold text-gray-500 hover:text-forest underline">
                    Reset filter pencarian
                </a>
            </div>
        <?php endif; ?>
    </form>

    <!-- Header Daftar Tantangan -->
    <div class="mb-5">
        <h2 class="font-extrabold text-xl text-gray-900">
            Tantangan terbuka (<?= count($matches) ?>)
        </h2>
    </div>

    <!-- Grid Kartu Tantangan -->
    <?php if (empty($matches)): ?>
        <div class="bg-white border border-gray-200 rounded-2xl p-10 text-center">
            <p class="text-gray-500 text-sm">Belum ada tantangan terbuka yang sesuai dengan filter pilihanmu.</p>
            <a href="match_create.php" class="inline-block mt-4 bg-limeaccent text-forest font-bold text-sm px-5 py-2.5 rounded-xl">
                + Buat Tantangan Baru
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ($matches as $m): 
                $attendanceRate = getAttendanceRate($m['attended_matches'], $m['total_matches']);
                
                // Warna badge pastel sesuai kategori (hijau lembut untuk olahraga, ungu lembut untuk esport)
                $badgeClass = ($m['category'] === 'Esport') 
                    ? 'bg-indigo-100/80 text-indigo-900' 
                    : 'bg-emerald-100/80 text-emerald-900';

                // Format biaya
                if ($m['cost_scheme'] === 'Gratis' || $m['total_cost'] == 0) {
                    $costTitle = 'Gratis';
                    $costSub = 'Tanpa biaya';
                } elseif ($m['cost_scheme'] === 'Loser Pays') {
                    $costTitle = 'Rp0 jika menang';
                    $costSub = 'Loser pays · total ' . formatRupiah($m['total_cost']);
                } else {
                    $costTitle = formatRupiah($m['total_cost'] / 2) . ' / tim';
                    $costSub = 'Patungan 50:50';
                }
            ?>
            <div class="bg-white border border-gray-200 rounded-2xl p-6 flex flex-col justify-between hover:border-gray-300 transition">
                <div>
                    <!-- Baris Atas: Badge Cabang & Teks Level -->
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <span class="text-xs font-bold px-2.5 py-1 rounded-md <?= $badgeClass ?>">
                            <?= htmlspecialchars($m['sport']) ?>
                        </span>
                        <span class="text-xs font-medium text-gray-500">
                            <?= htmlspecialchars($m['skill_level']) ?>
                        </span>
                    </div>

                    <!-- Nama Tim & Skor Reputasi -->
                    <h3 class="font-extrabold text-xl text-gray-900 leading-snug">
                        <?= htmlspecialchars($m['team_name']) ?>
                    </h3>
                    <div class="flex items-center gap-1.5 text-xs text-gray-500 mt-1 mb-5">
                        <span class="text-gray-700 font-semibold">★ <?= number_format($m['fair_play_score'], 1) ?></span>
                        <span>·</span>
                        <span>Hadir <?= $attendanceRate ?>%</span>
                    </div>

                    <!-- Jadwal & Lokasi -->
                    <div class="border-t border-gray-100 pt-4 mb-5 space-y-1">
                        <div class="font-bold text-sm text-gray-900">
                            <?= formatTanggalIndo($m['match_date']) ?> · <?= date('H.i', strtotime($m['start_time'])) ?>
                        </div>
                        <div class="text-sm text-gray-500">
                            <?= htmlspecialchars($m['venue_name']) ?>, <?= htmlspecialchars($m['city']) ?>
                        </div>
                    </div>
                </div>

                <!-- Baris Bawah: Skema Biaya & Tombol Hijau Gelap -->
                <div class="border-t border-gray-100 pt-4 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-extrabold text-sm text-gray-900"><?= $costTitle ?></div>
                        <div class="text-xs text-gray-500 mt-0.5"><?= $costSub ?></div>
                    </div>
                    <a href="match_detail.php?id=<?= $m['id'] ?>" class="bg-forest hover:bg-opacity-90 text-white font-semibold text-xs px-4 py-2.5 rounded-lg transition whitespace-nowrap">
                        Lihat detail
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>