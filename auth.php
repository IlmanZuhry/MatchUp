<?php
require_once 'config/database.php';

if (isset($_SESSION['team_id'])) {
    header('Location: dashboard.php');
    exit;
}

$activeTab = ($_GET['tab'] ?? 'login') === 'register' ? 'register' : 'login';
$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

include 'includes/header.php';
?>

<!-- Header Blok Hijau Gelap -->
<section class="bg-forest text-white pt-6 pb-16">
    <div class="max-w-lg mx-auto px-4 sm:px-6 text-center">
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
            <?= $activeTab === 'login' ? 'Masuk ke MatchUp' : 'Daftarkan timmu, mulai cari lawan' ?>
        </h1>
        <p class="text-gray-300 text-sm mt-1.5">
            <?= $activeTab === 'login' ? 'Kelola jadwal sparring dan tantangan masuk timmu.' : 'Satu akun untuk satu kapten dan satu tim.' ?>
        </p>
    </div>
</section>

<!-- Main Container dengan Lebar Penuh (w-full) -->
<main class="flex-grow w-full max-w-lg mx-auto px-4 sm:px-6 -mt-8 pb-12">
    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 shadow-sm w-full">

        <!-- Tab Switcher (Masuk / Daftar) -->
        <div class="grid grid-cols-2 bg-surface p-1 rounded-xl mb-6 border border-gray-200 text-sm font-bold">
            <a href="auth.php?tab=login" class="text-center py-2.5 rounded-lg transition <?= $activeTab === 'login' ? 'bg-forest text-white shadow-sm' : 'text-gray-600 hover:text-forest' ?>">
                Masuk
            </a>
            <a href="auth.php?tab=register" class="text-center py-2.5 rounded-lg transition <?= $activeTab === 'register' ? 'bg-forest text-white shadow-sm' : 'text-gray-600 hover:text-forest' ?>">
                Daftar
            </a>
        </div>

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

        <?php if ($activeTab === 'login'): ?>
            <!-- Form Masuk -->
            <form action="actions/auth_login.php" method="POST" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-800 mb-1.5">Email</label>
                    <input type="email" name="email" required placeholder="kapten@email.com"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-800 mb-1.5">Kata sandi</label>
                    <input type="password" name="password" required placeholder="••••••••"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
                </div>
                <div class="pt-2">
                    <button type="submit" class="w-full bg-forest hover:bg-opacity-95 text-white font-bold py-3 rounded-xl text-sm transition">
                        Masuk
                    </button>
                </div>
                <p class="text-xs text-gray-400 text-center pt-2">
                    Akun demo: <span class="font-mono text-gray-600">rajawali@matchup.id</span> · sandi: <span class="font-mono text-gray-600">password</span>
                </p>
            </form>
        <?php else: ?>
            <!-- Form Daftar Akun Tim -->
            <form action="actions/auth_register.php" method="POST" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-800 mb-1.5">Nama kapten</label>
                        <input type="text" name="captain_name" required placeholder="Andi Pratama"
                            class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-800 mb-1.5">Nama tim</label>
                        <input type="text" name="team_name" required placeholder="Garuda FC"
                            class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-800 mb-1.5">Email</label>
                    <input type="email" name="email" required placeholder="kapten@email.com"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-800 mb-1.5">Kata sandi</label>
                    <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-800 mb-1.5">Kategori</label>
                        <select name="category" id="regCategorySelect" onchange="updateRegisterSports()"
                            class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm bg-white focus:outline-none focus:border-forest">
                            <option value="Olahraga">Olahraga</option>
                            <option value="Esport">Esport</option>
                        </select>
                    </div>
                    <div>
                        <label id="regSportLabel" class="block text-xs font-bold text-gray-800 mb-1.5">Cabang olahraga</label>
                        <select name="sport" id="regSportSelect" required
                            class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm bg-white focus:outline-none focus:border-forest">
                            <option value="Futsal">Futsal</option>
                            <option value="Mini Soccer">Mini Soccer</option>
                            <option value="Basket">Basket</option>
                            <option value="Bulu Tangkis">Bulu Tangkis</option>
                            <option value="Padel">Padel</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-800 mb-1.5">Kota / area</label>
                        <input type="text" name="city" id="regCityInput" required placeholder="Bandung"
                            class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-800 mb-1.5">Level kemahiran</label>
                        <select name="skill_level" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm bg-white focus:outline-none focus:border-forest">
                            <option value="Pemula">Pemula</option>
                            <option value="Menengah">Menengah</option>
                            <option value="Kompetitif">Kompetitif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-800 mb-1.5">Nomor WhatsApp</label>
                    <input type="text" name="whatsapp" required placeholder="08XXXXXXXXXX"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:outline-none focus:border-forest">
                    <p class="text-[11px] text-gray-400 mt-1">Digunakan untuk tombol chat otomatis saat tantangan disepakati.</p>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full bg-limeaccent hover:brightness-95 text-forest font-extrabold py-3 rounded-xl text-sm transition">
                        Buat akun tim
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>

<script>
const regSportsOptions = {
    Olahraga: ['Futsal', 'Mini Soccer', 'Basket', 'Bulu Tangkis', 'Padel'],
    Esport: ['Mobile Legends', 'Valorant', 'PUBG Mobile', 'eFootball', 'Dota 2']
};

function updateRegisterSports() {
    const cat = document.getElementById('regCategorySelect').value;
    const sportSelect = document.getElementById('regSportSelect');
    const sportLabel = document.getElementById('regSportLabel');
    const cityInput = document.getElementById('regCityInput');

    sportSelect.innerHTML = regSportsOptions[cat]
        .map(s => `<option value="${s}">${s}</option>`)
        .join('');

    if (cat === 'Esport') {
        sportLabel.innerText = 'Judul game';
        if (cityInput.value === '') {
            cityInput.value = 'Online';
        }
    } else {
        sportLabel.innerText = 'Cabang olahraga';
        if (cityInput.value === 'Online') {
            cityInput.value = '';
        }
    }
}
</script>

<?php include 'includes/footer.php'; ?>