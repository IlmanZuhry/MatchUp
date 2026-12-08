<footer class="bg-white border-t border-gray-200 mt-16 py-6 text-center text-xs text-gray-500">
    &copy; <?= date('Y') ?> <strong>MatchUp</strong> — Jadwal jelas, patungan jelas, reputasi tim terlihat.
</footer>

<!-- Modal Konfirmasi Hapus Jadwal (Global) -->
<div id="deleteMatchModal" onclick="if(event.target === this) closeDeleteModal()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-xs px-4 transition-opacity">
    <div id="deleteMatchCard" class="bg-white border border-gray-200 rounded-2xl max-w-sm w-full p-6 shadow-xl transform scale-95 opacity-0 transition-all duration-150">
        <div class="w-11 h-11 rounded-xl bg-red-50 text-red-600 flex items-center justify-center mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="3 6 5 6 21 6"/>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                <line x1="10" y1="11" x2="10" y2="17"/>
                <line x1="14" y1="11" x2="14" y2="17"/>
            </svg>
        </div>

        <h3 class="text-lg font-extrabold text-gray-900">Hapus jadwal tantangan?</h3>
        <p class="text-sm text-gray-500 mt-1 leading-relaxed">
            Jadwal <strong id="deleteMatchTitle" class="text-gray-800"></strong> beserta seluruh pengajuan sparring yang masuk pada jadwal ini akan dihapus permanen.
        </p>

        <div class="mt-6 flex items-center justify-end gap-3">
            <button type="button" onclick="closeDeleteModal()"
                class="px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 font-semibold text-xs hover:bg-gray-50 transition">
                Batal
            </button>
            <form action="actions/match_delete.php" method="POST">
                <input type="hidden" name="match_id" id="deleteMatchIdInput" value="">
                <button type="submit"
                    class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs transition shadow-xs">
                    Ya, Hapus Jadwal
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function openDeleteModal(matchId, matchTitle) {
    document.getElementById('deleteMatchIdInput').value = matchId;
    document.getElementById('deleteMatchTitle').innerText = matchTitle;

    const modal = document.getElementById('deleteMatchModal');
    const card = document.getElementById('deleteMatchCard');

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    requestAnimationFrame(() => {
        card.classList.remove('scale-95', 'opacity-0');
        card.classList.add('scale-100', 'opacity-100');
    });
}

function closeDeleteModal() {
    const modal = document.getElementById('deleteMatchModal');
    const card = document.getElementById('deleteMatchCard');

    card.classList.remove('scale-100', 'opacity-100');
    card.classList.add('scale-95', 'opacity-0');

    setTimeout(() => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }, 150);
}

// Tutup modal saat tombol Esc ditekan
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const modal = document.getElementById('deleteMatchModal');
        if (modal && !modal.classList.contains('hidden')) {
            closeDeleteModal();
        }
    }
});
</script>
</body>
</html>