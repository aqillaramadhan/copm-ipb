</main>

    <footer class="bg-white border-t border-slate-200 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500">
            <p>Sistem Basis Data Coordinate Posting Media (COPM) — Kelompok 7 Paralel 8</p>
            <p class="mt-1 sm:mt-0">Program Studi Kecerdasan Buatan, IPB University • PostgreSQL 15+</p>
        </div>
    </footer>

    <script>
        function confirmDelete(id, judul) {
            return confirm('Yakin ingin menghapus pengajuan ' + id + ' ("' + judul + '")?\n\nPerhatian: Data subtype terkait dan riwayat log juga akan terhapus (ON DELETE CASCADE).');
        }
    </script>
</body>
</html>
