{{-- Bagian tab riwayat periode: daftar periode tersimpan dan aksi riwayat. --}}
        <!-- SECTION 2: RIWAYAT PERIODE TERSIMPAN -->
        <div id="section-history" class="hidden space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 sm:p-6">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-slate-100 pb-4 mb-6">
                    <div>
                        <h2 class="font-bold text-base sm:text-lg text-slate-800">Daftar Periode Tersimpan</h2>
                        <p class="text-xs text-slate-500">Lihat, cari, sortir, atau download file Excel spesifik per periode.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-2.5 sm:gap-3 mb-6">
                    <div class="relative md:col-span-1">
                        <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-3 text-slate-400"></i>
                        <input type="text" id="history-search-input" aria-label="Cari nama periode" onkeyup="renderHistoryCards()" placeholder="Cari Nama Periode..." class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs uppercase font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                    </div>

                    <div>
                        <select id="history-filter-month" aria-label="Filter bulan riwayat" onchange="renderHistoryCards()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all">
                            <option value="">-- SEMUA BULAN --</option>
                            <option value="JANUARI">JANUARI</option>
                            <option value="FEBRUARI">FEBRUARI</option>
                            <option value="MARET">MARET</option>
                            <option value="APRIL">APRIL</option>
                            <option value="MEI">MEI</option>
                            <option value="JUNI">JUNI</option>
                            <option value="JULI">JULI</option>
                            <option value="AGUSTUS">AGUSTUS</option>
                            <option value="SEPTEMBER">SEPTEMBER</option>
                            <option value="OKTOBER">OKTOBER</option>
                            <option value="NOVEMBER">NOVEMBER</option>
                            <option value="DESEMBER">DESEMBER</option>
                        </select>
                    </div>
                    
                    <div>
                        <select id="history-filter-year" aria-label="Filter tahun riwayat" onchange="renderHistoryCards()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all">
                            <option value="">-- SEMUA TAHUN --</option>
                        </select>
                    </div>

                    <div>
                        <select id="history-sort-by" aria-label="Urutan riwayat periode" onchange="renderHistoryCards()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all">
                            <option value="period_asc">SORTIR: TANGGAL PERIODE (TERLAMA -> TERBARU)</option>
                            <option value="period_desc">SORTIR: TANGGAL PERIODE (TERBARU -> TERLAMA)</option>
                            <option value="created_desc">SORTIR: TANGGAL DIBUAT (TERBARU)</option>
                            <option value="created_asc">SORTIR: TANGGAL DIBUAT (TERLAMA)</option>
                            <option value="updated_desc">SORTIR: TANGGAL DIMODIFIKASI (TERBARU)</option>
                        </select>
                    </div>

                    <div>
                        <select id="history-per-page" aria-label="Jumlah riwayat per halaman" onchange="changeHistoryPerPage(this.value)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all">
                            <option value="6">TAMPILKAN: 6 PER HALAMAN</option>
                            <option value="12" selected>TAMPILKAN: 12 PER HALAMAN</option>
                            <option value="24">TAMPILKAN: 24 PER HALAMAN</option>
                            <option value="48">TAMPILKAN: 48 PER HALAMAN</option>
                        </select>
                    </div>
                </div>

                <div id="history-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                </div>
            </div>
        </div>

