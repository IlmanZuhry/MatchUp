<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MatchUp — Platform Cari Lawan Sparring</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
                    colors: {
                        forest: '#112217',
                        limeaccent: '#C8F560',
                        surface: '#F6F7F5'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-surface text-gray-900 min-h-screen flex flex-col">

<?php 
$currentPage = basename($_SERVER['PHP_SELF']); 
$viewedProfileId = (int)($_GET['id'] ?? ($_SESSION['team_id'] ?? 0));
$isOwnProfile = ($currentPage === 'team_profile.php' && isset($_SESSION['team_id']) && $viewedProfileId === (int)$_SESSION['team_id']);
?>

<nav class="bg-forest text-white sticky top-0 z-50">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-20 flex items-center justify-between">
        <!-- Logo MatchUp -->
        <a href="index.php" class="text-2xl font-extrabold tracking-tight flex items-center">
            <span class="text-limeaccent">Match</span><span class="text-white">Up</span>
        </a>

        <!-- Menu Navigasi -->
        <div class="flex items-center gap-4 md:gap-6 text-sm font-medium">
            <a href="index.php" class="<?= $currentPage === 'index.php' ? 'text-white font-semibold' : 'text-gray-300 hover:text-white' ?> transition">
                Jelajah
            </a>
            <a href="<?= isset($_SESSION['team_id']) ? 'dashboard.php' : 'auth.php' ?>" class="<?= $currentPage === 'dashboard.php' ? 'text-white font-semibold' : 'text-gray-300 hover:text-white' ?> transition">
                Dashboard
            </a>

            <?php if (isset($_SESSION['team_id'])): ?>
                <a href="team_profile.php?id=<?= $_SESSION['team_id'] ?>" class="hidden sm:inline <?= $isOwnProfile ? 'text-white font-semibold' : 'text-gray-300 hover:text-white' ?> transition">
                    Profil Tim
                </a>

                <a href="match_create.php" class="bg-limeaccent hover:brightness-95 text-forest font-bold px-4 py-2.5 rounded-lg transition shadow-sm">
                    + Buat Tantangan
                </a>

                <!-- Penanda Akun Login + Tombol Keluar -->
                <div class="flex items-center gap-2 pl-2 border-l border-white/15">
                    <span class="hidden lg:inline-block text-xs text-gray-300 font-semibold max-w-[110px] truncate" title="Sedang login sebagai <?= htmlspecialchars($_SESSION['team_name']) ?>">
                        <?= htmlspecialchars($_SESSION['team_name']) ?>
                    </span>
                    <button type="button" onclick="openLogoutModal()" title="Keluar dari akun <?= htmlspecialchars($_SESSION['team_name']) ?>"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-white/20 bg-white/5 hover:bg-red-500/20 hover:border-red-400/50 text-gray-200 hover:text-red-200 text-xs font-semibold transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        <span class="hidden md:inline">Keluar</span>
                    </button>
                </div>
            <?php else: ?>
                <a href="auth.php" class="<?= $currentPage === 'auth.php' ? 'text-white font-semibold' : 'text-gray-300 hover:text-white' ?> transition">
                    Masuk
                </a>
                <a href="auth.php" class="bg-limeaccent hover:brightness-95 text-forest font-bold px-4 py-2.5 rounded-lg transition shadow-sm">
                    + Buat Tantangan
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php if (isset($_SESSION['team_id'])): ?>
<!-- Modal Validasi Konfirmasi Logout -->
<div id="logoutModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-xs px-4">
    <div class="bg-white border border-gray-200 rounded-2xl max-w-sm w-full p-6 shadow-xl">
        <div class="w-11 h-11 rounded-xl bg-red-50 text-red-600 flex items-center justify-center mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
        </div>
        <h3 class="text-lg font-extrabold text-gray-900">Keluar dari MatchUp?</h3>
        <p class="text-sm text-gray-500 mt-1">
            Sesi login kapten <strong><?= htmlspecialchars($_SESSION['team_name']) ?></strong> akan diakhiri. Kamu harus masuk kembali untuk mengelola jadwal sparring.
        </p>
        <div class="mt-6 flex items-center justify-end gap-3">
            <button type="button" onclick="closeLogoutModal()" class="px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 font-semibold text-xs hover:bg-gray-50 transition">
                Batal
            </button>
            <form action="actions/auth_logout.php" method="POST">
                <input type="hidden" name="confirm_logout" value="1">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs transition">
                    Ya, Keluar
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function openLogoutModal() {
    const modal = document.getElementById('logoutModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closeLogoutModal() {
    const modal = document.getElementById('logoutModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
<?php endif; ?>