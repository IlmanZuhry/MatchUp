<?php
require_once 'config/database.php';

if (!isset($_SESSION['team_id'])) {
    header('Location: auth.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
$stmt->execute([$_SESSION['team_id']]);
$team = $stmt->fetch();

include 'includes/header.php';
?>

<!-- Header Blok Hijau Gelap -->
<section class="bg-forest text-white pt-4 pb-10">
    <div class="max-w-3xl mx-auto px-4 sm:px-6">
        <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
            Buat tantangan baru
        </h1>
        <p class="text-gray-300 text-sm mt-1.5">
            Tentukan jadwal, lokasi, dan skema patungan secara transparan.
        </p>
    </div>
</section>

<!-- Main Form -->
<main class="flex-grow max-w-3xl w-full mx-auto px-4 sm:px-6 py-8">
    <form action="actions/match_create.php" method="POST" class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 shadow-sm space-y-5">
        
        <input type="hidden" name="category" id="categoryInput" value="Olahraga">
        <input type="hidden" name="city" id="cityInput" value="<?= htmlspecialchars($team['city']) ?>">
        <input type="hidden" name="skill_level" value="<?= htmlspecialchars($team['skill_level']) ?>">

        <!-- Toggle Olahraga vs Esport -->
        <div class="grid grid-cols-2 gap-3">
            <button type="button" id="btnOlahraga" onclick="setCategory('Olahraga')"
                class="py-3 rounded-xl font-bold text-sm border transition bg-forest text-white border-forest">
                Olahraga
            </button>
            <button type="button" id="btnEsport" onclick="setCategory('Esport')"
                class="py-3 rounded-xl font-bold text-sm border transition bg-white text-gray-800 border-gray-300 hover:bg-gray-50">
                Esport
            </button>
        </div>

        <!-- Baris 1: 3 Kolom (Cabang, Status booking, Nama lapangan) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label id="labelSport" class="block text-xs font-bold text-gray-800 mb-1.5">Cabang olahraga</label>
                <select name="sport" id="sportSelect" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm bg-white focus:outline-none focus:border-forest">
                    <option value="Futsal">Futsal</option>
                    <option value="Mini Soccer">Mini Soccer</option>
                    <option value="Basket">Basket</option>
                    <option value="Bulu Tangkis">Bulu Tangkis</option>
                    <option value="Padel">Padel</option>
                </select>
            </div>

            <div>
                <label id="labelBooking" class="block text-xs font-bold text-gray-800 mb-1.5">Status booking lapangan</label>
                <select name="booking_status" id="bookingSelect" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm bg-white focus:outline-none focus:border-forest">
                    <option value="Sudah di-booking">Sudah di-booking</option>
                    <option value="Akan di-booking bersama">Akan di-booking bersama</option>
                </select>
            </div>

            <div>
                <label id="labelVenue" class="block text-xs font-bold text-gray-800 mb-1.5">Nama lapangan</label>
                <input type="text" name="venue_name" id="venueInput" required placeholder="GOR Cempaka"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
            </div>
        </div>

        <!-- Baris 2: Alamat lapangan (1 baris penuh) -->
        <div>
            <label id="labelAddress" class="block text-xs font-bold text-gray-800 mb-1.5">Alamat lapangan</label>
            <input type="text" name="venue_address" id="addressInput" required placeholder="Jalan, kota"
                class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
        </div>

        <!-- Baris 3: Tanggal & Jam mulai (2 kolom) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-800 mb-1.5">Tanggal</label>
                <input type="date" name="match_date" required min="<?= date('Y-m-d') ?>"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-800 mb-1.5">Jam mulai</label>
                <input type="time" name="start_time" required
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
            </div>
        </div>

        <!-- Baris 4: Total biaya sewa & Skema pembagian (2 kolom) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-800 mb-1.5">Total biaya sewa (Rp)</label>
                <input type="number" name="total_cost" id="totalCostInput" value="200000" min="0" step="5000" oninput="updateCostPreview()"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-800 mb-1.5">Skema pembagian</label>
                <select name="cost_scheme" id="costSchemeSelect" onchange="updateCostPreview()"
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white focus:outline-none focus:border-forest">
                    <option value="50:50">50:50</option>
                    <option value="Loser Pays">Loser Pays</option>
                    <option value="Gratis">Gratis</option>
                </select>
            </div>
        </div>

        <!-- Kotak Kalkulasi Otomatis -->
        <div id="costPreviewBox" class="bg-emerald-50/90 text-emerald-950 font-bold text-sm px-4 py-3.5 rounded-xl">
            Tiap tim membayar Rp100.000
        </div>

        <!-- Tombol Batal & Publikasikan -->
        <div class="pt-2 flex items-center justify-end gap-5">
            <a href="index.php" class="text-sm font-bold text-forest underline hover:opacity-80">
                Batal
            </a>
            <button type="submit" class="bg-limeaccent hover:brightness-95 text-forest font-extrabold text-sm px-6 py-3 rounded-xl transition">
                Publikasikan
            </button>
        </div>
    </form>
</main>

<script>
const defaultCity = <?= json_encode($team['city']) ?>;
const sportsOptions = {
    Olahraga: ['Futsal', 'Mini Soccer', 'Basket', 'Bulu Tangkis', 'Padel'],
    Esport: ['Mobile Legends', 'Valorant', 'PUBG Mobile', 'eFootball', 'Dota 2']
};

function setCategory(cat) {
    document.getElementById('categoryInput').value = cat;
    const btnO = document.getElementById('btnOlahraga');
    const btnE = document.getElementById('btnEsport');
    const sportSelect = document.getElementById('sportSelect');

    sportSelect.innerHTML = sportsOptions[cat].map(s => `<option value="${s}">${s}</option>`).join('');

    if (cat === 'Olahraga') {
        btnO.className = "py-3 rounded-xl font-bold text-sm border transition bg-forest text-white border-forest";
        btnE.className = "py-3 rounded-xl font-bold text-sm border transition bg-white text-gray-800 border-gray-300 hover:bg-gray-50";
        document.getElementById('labelSport').innerText = "Cabang olahraga";
        document.getElementById('labelBooking').innerText = "Status booking lapangan";
        document.getElementById('bookingSelect').innerHTML = `<option value="Sudah di-booking">Sudah di-booking</option><option value="Akan di-booking bersama">Akan di-booking bersama</option>`;
        document.getElementById('labelVenue').innerText = "Nama lapangan";
        document.getElementById('venueInput').placeholder = "GOR Cempaka";
        document.getElementById('labelAddress').innerText = "Alamat lapangan";
        document.getElementById('addressInput').placeholder = "Jalan, kota";
        document.getElementById('cityInput').value = defaultCity;
        document.getElementById('totalCostInput').value = 200000;
        document.getElementById('costSchemeSelect').value = '50:50';
    } else {
        btnE.className = "py-3 rounded-xl font-bold text-sm border transition bg-forest text-white border-forest";
        btnO.className = "py-3 rounded-xl font-bold text-sm border transition bg-white text-gray-800 border-gray-300 hover:bg-gray-50";
        document.getElementById('labelSport').innerText = "Judul game";
        document.getElementById('labelBooking').innerText = "Status room";
        document.getElementById('bookingSelect').innerHTML = `<option value="Room Siap">Room Siap</option><option value="Buat Room Saat Jam Main">Buat Room Saat Jam Main</option>`;
        document.getElementById('labelVenue').innerText = "Platform / Format";
        document.getElementById('venueInput').placeholder = "Online Custom Room (BO3)";
        document.getElementById('labelAddress').innerText = "Info Lobby / Discord";
        document.getElementById('addressInput').placeholder = "Server Indonesia / Link Discord";
        document.getElementById('cityInput').value = "Online";
        document.getElementById('totalCostInput').value = 0;
        document.getElementById('costSchemeSelect').value = 'Gratis';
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
</script>

<?php include 'includes/footer.php'; ?>