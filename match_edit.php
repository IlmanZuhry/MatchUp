<?php
require_once 'config/database.php';

if (!isset($_SESSION['team_id'])) {
    header('Location: auth.php');
    exit;
}

$matchId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM matches WHERE id = ? AND host_team_id = ?");
$stmt->execute([$matchId, $_SESSION['team_id']]);
$match = $stmt->fetch();

if (!$match) {
    $_SESSION['error'] = "Jadwal tidak ditemukan atau bukan milik timmu.";
    header('Location: dashboard.php?tab=my_matches');
    exit;
}

if ($match['status'] !== 'OPEN') {
    $_SESSION['error'] = "Jadwal yang sudah disepakati tidak dapat diubah.";
    header('Location: dashboard.php?tab=my_matches');
    exit;
}

include 'includes/header.php';
?>

<!-- Header Blok Hijau Gelap -->
<section class="bg-forest text-white pt-4 pb-10">
    <div class="max-w-3xl mx-auto px-4 sm:px-6">
        <a href="match_detail.php?id=<?= $match['id'] ?>" class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-300 hover:text-white mb-3 transition">
            ← Kembali ke detail
        </a>
        <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
            Edit jadwal tantangan
        </h1>
        <p class="text-gray-300 text-sm mt-1.5">
            Perbarui informasi lapangan, waktu, atau skema patungan biaya.
        </p>
    </div>
</section>

<!-- Main Form -->
<main class="flex-grow max-w-3xl w-full mx-auto px-4 sm:px-6 py-8">
    <form action="actions/match_update.php" method="POST" class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 shadow-sm space-y-5">
        <input type="hidden" name="match_id" value="<?= $match['id'] ?>">
        <input type="hidden" name="category" id="categoryInput" value="<?= htmlspecialchars($match['category']) ?>">

        <!-- Toggle Olahraga vs Esport -->
        <div class="grid grid-cols-2 gap-3">
            <button type="button" id="btnOlahraga" onclick="setCategory('Olahraga')"
                class="py-3 rounded-xl font-bold text-sm border transition <?= $match['category'] === 'Olahraga' ? 'bg-forest text-white border-forest' : 'bg-white text-gray-800 border-gray-300' ?>">
                Olahraga
            </button>
            <button type="button" id="btnEsport" onclick="setCategory('Esport')"
                class="py-3 rounded-xl font-bold text-sm border transition <?= $match['category'] === 'Esport' ? 'bg-forest text-white border-forest' : 'bg-white text-gray-800 border-gray-300' ?>">
                Esport
            </button>
        </div>

        <!-- Baris 1 -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label id="labelSport" class="block text-xs font-bold text-gray-800 mb-1.5">
                    <?= $match['category'] === 'Esport' ? 'Judul game' : 'Cabang olahraga' ?>
                </label>
                <select name="sport" id="sportSelect" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm bg-white focus:outline-none focus:border-forest"></select>
            </div>

            <div>
                <label id="labelBooking" class="block text-xs font-bold text-gray-800 mb-1.5">
                    <?= $match['category'] === 'Esport' ? 'Status room' : 'Status booking lapangan' ?>
                </label>
                <select name="booking_status" id="bookingSelect" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm bg-white focus:outline-none focus:border-forest"></select>
            </div>

            <div>
                <label id="labelVenue" class="block text-xs font-bold text-gray-800 mb-1.5">
                    <?= $match['category'] === 'Esport' ? 'Platform / Format' : 'Nama lapangan' ?>
                </label>
                <input type="text" name="venue_name" id="venueInput" required value="<?= htmlspecialchars($match['venue_name']) ?>"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
            </div>
        </div>

        <!-- Baris 2: Alamat -->
        <div>
            <label id="labelAddress" class="block text-xs font-bold text-gray-800 mb-1.5">
                <?= $match['category'] === 'Esport' ? 'Info Lobby / Discord' : 'Alamat lapangan' ?>
            </label>
            <input type="text" name="venue_address" id="addressInput" required value="<?= htmlspecialchars($match['venue_address']) ?>"
                class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
        </div>

        <!-- Baris 3: Tanggal & Jam -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-800 mb-1.5">Tanggal</label>
                <input type="date" name="match_date" required value="<?= htmlspecialchars($match['match_date']) ?>"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-800 mb-1.5">Jam mulai</label>
                <input type="time" name="start_time" required value="<?= date('H:i', strtotime($match['start_time'])) ?>"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
            </div>
        </div>

        <!-- Baris 4: Biaya & Skema -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-800 mb-1.5">Total biaya sewa (Rp)</label>
                <input type="number" name="total_cost" id="totalCostInput" value="<?= (int)$match['total_cost'] ?>" min="0" step="5000" oninput="updateCostPreview()"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-800 mb-1.5">Skema pembagian</label>
                <select name="cost_scheme" id="costSchemeSelect" onchange="updateCostPreview()"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white focus:outline-none focus:border-forest">
                    <option value="50:50" <?= $match['cost_scheme'] === '50:50' ? 'selected' : '' ?>>50:50</option>
                    <option value="Loser Pays" <?= $match['cost_scheme'] === 'Loser Pays' ? 'selected' : '' ?>>Loser Pays</option>
                    <option value="Gratis" <?= $match['cost_scheme'] === 'Gratis' ? 'selected' : '' ?>>Gratis</option>
                </select>
            </div>
        </div>

        <!-- Kotak Kalkulasi Otomatis -->
        <div id="costPreviewBox" class="bg-emerald-50/90 text-emerald-950 font-bold text-sm px-4 py-3.5 rounded-xl"></div>

        <!-- Tombol Simpan -->
        <div class="pt-2 flex items-center justify-end gap-5">
            <a href="dashboard.php?tab=my_matches" class="text-sm font-bold text-forest underline hover:opacity-80">
                Batal
            </a>
            <button type="submit" class="bg-limeaccent hover:brightness-95 text-forest font-extrabold text-sm px-6 py-3 rounded-xl transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</main>

<script>
const initialSport = <?= json_encode($match['sport']) ?>;
const initialBooking = <?= json_encode($match['booking_status']) ?>;
const sportsOptions = {
    Olahraga: ['Futsal', 'Mini Soccer', 'Basket', 'Bulu Tangkis', 'Padel'],
    Esport: ['Mobile Legends', 'Valorant', 'PUBG Mobile', 'eFootball', 'Dota 2']
};
const bookingOptions = {
    Olahraga: ['Sudah di-booking', 'Akan di-booking bersama'],
    Esport: ['Room Siap', 'Buat Room Saat Jam Main']
};

function populateSelects(cat, selectedSport = '', selectedBooking = '') {
    const sportSelect = document.getElementById('sportSelect');
    const bookingSelect = document.getElementById('bookingSelect');
    sportSelect.innerHTML = sportsOptions[cat].map(s => `<option value="${s}" ${s === selectedSport ? 'selected' : ''}>${s}</option>`).join('');
    bookingSelect.innerHTML = bookingOptions[cat].map(b => `<option value="${b}" ${b === selectedBooking ? 'selected' : ''}>${b}</option>`).join('');
}

function setCategory(cat) {
    document.getElementById('categoryInput').value = cat;
    const btnO = document.getElementById('btnOlahraga');
    const btnE = document.getElementById('btnEsport');
    populateSelects(cat);

    if (cat === 'Olahraga') {
        btnO.className = "py-3 rounded-xl font-bold text-sm border transition bg-forest text-white border-forest";
        btnE.className = "py-3 rounded-xl font-bold text-sm border transition bg-white text-gray-800 border-gray-300";
        document.getElementById('labelSport').innerText = "Cabang olahraga";
        document.getElementById('labelBooking').innerText = "Status booking lapangan";
        document.getElementById('labelVenue').innerText = "Nama lapangan";
        document.getElementById('labelAddress').innerText = "Alamat lapangan";
    } else {
        btnE.className = "py-3 rounded-xl font-bold text-sm border transition bg-forest text-white border-forest";
        btnO.className = "py-3 rounded-xl font-bold text-sm border transition bg-white text-gray-800 border-gray-300";
        document.getElementById('labelSport').innerText = "Judul game";
        document.getElementById('labelBooking').innerText = "Status room";
        document.getElementById('labelVenue').innerText = "Platform / Format";
        document.getElementById('labelAddress').innerText = "Info Lobby / Discord";
    }
    updateCostPreview();
}

function updateCostPreview() {
    const total = parseInt(document.getElementById('totalCostInput').value) || 0;
    const scheme = document.getElementById('costSchemeSelect').value;
    const box = document.getElementById('costPreviewBox');
    const formatRp = (num) => 'Rp' + num.toLocaleString('id-ID');

    if (scheme === 'Gratis' || total === 0) {
        box.innerText = 'Pertandingan gratis tanpa biaya sewa';
    } else if (scheme === 'Loser Pays') {
        box.innerText = `Tim pemenang membayar Rp0 · Tim kalah membayar ${formatRp(total)}`;
    } else {
        box.innerText = `Tiap tim membayar ${formatRp(Math.round(total / 2))}`;
    }
}

// Inisialisasi nilai awal saat halaman dimuat
populateSelects(<?= json_encode($match['category']) ?>, initialSport, initialBooking);
updateCostPreview();
</script>

<?php include 'includes/footer.php'; ?>