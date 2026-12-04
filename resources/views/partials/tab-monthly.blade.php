{{-- Bagian tab akumulasi bulanan: rekap rit/tonase tiap bulan. --}}
        <!-- SECTION 3: AKUMULASI BULANAN PER ARMADA (PERBAIKAN POIN 2 & POIN 3) -->
        <div id="section-monthly" class="hidden space-y-6">
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-4 sm:p-8">
                <div class="text-center max-w-2xl mx-auto mb-6 sm:mb-8">
                    <div class="inline-flex bg-blue-100 text-blue-700 p-2.5 sm:p-3 rounded-2xl mb-2 sm:mb-3">
                        <i data-lucide="calculator" class="w-6 h-6 sm:w-8 sm:h-8"></i>
                    </div>
                    <h2 class="text-lg sm:text-2xl font-black text-slate-800">Akumulasi Data Sampah Bulanan</h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">Silahkan klik menu data yang ingin ditampilkan di bawah ini.</p>
                </div>

                <div class="flex flex-col md:flex-row items-center justify-between gap-3 bg-slate-50 p-3 sm:p-4 rounded-2xl border border-slate-200 mb-6">
                    
                    <!-- POIN 2: Tombol Sub-Tab Menggunakan Grid Supaya SELALU Seukuran & Sejajar di HP saat diklik -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 w-full md:w-auto">
                        <button id="sub-btn-monthly-rit" onclick="switchMonthlySubTab('rit')" class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all shadow-sm flex items-center justify-center space-x-2 bg-blue-600 text-white border border-blue-600 cursor-pointer">
                            <i data-lucide="truck" class="w-4 h-4 shrink-0"></i>
                            <span class="truncate">Akumulasi Ritasi Sampah per Bulan</span>
                        </button>

                        <button id="sub-btn-monthly-ton" onclick="switchMonthlySubTab('ton')" class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all shadow-sm flex items-center justify-center space-x-2 bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 cursor-pointer">
                            <i data-lucide="scale" class="w-4 h-4 shrink-0"></i>
                            <span class="truncate">Akumulasi Tonase Sampah per Bulan</span>
                        </button>
                    </div>

                    <div class="flex items-center space-x-2 w-full md:w-auto justify-between sm:justify-end border-t md:border-t-0 pt-3 md:pt-0 border-slate-200">
                        <label for="monthly-filter-year" class="text-xs font-bold text-slate-600 uppercase whitespace-nowrap">PILIH TAHUN:</label>
                        <select id="monthly-filter-year" aria-label="Tahun akumulasi bulanan" onchange="renderMonthlyTable()" class="px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-bold focus:ring-2 focus:ring-blue-600 focus:outline-none">
                        </select>

                        <!-- Tombol Export Excel (dipindahkan dari Header) -->
                        <button onclick="openExportYearModal()" class="flex items-center space-x-1.5 px-3 py-2 bg-blue-600 hover:bg-blue-500 active:scale-95 text-white rounded-xl shadow-md text-xs font-bold cursor-pointer transition-all whitespace-nowrap" title="Export Rekap Tahunan ke Excel">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4 shrink-0"></i>
                            <span>Export Excel</span>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <h3 id="monthly-view-title" class="font-bold text-xs sm:text-sm text-slate-800 flex items-center space-x-1.5 sm:space-x-2">
                        <i data-lucide="bar-chart-2" class="w-4 h-4 text-blue-600"></i>
                        <span>Akumulasi Ritasi Sampah (RIT)</span>
                    </h3>
                    <span id="monthly-year-badge" class="text-[10px] sm:text-xs font-bold text-blue-600 bg-blue-50 px-2 sm:px-2.5 py-1 rounded-lg border border-blue-200">TAHUN 2026</span>
                </div>

                <!-- POIN 3: PANDUAN BANNER GESER UNTUK LAYAR HP -->
                <div class="sm:hidden mb-2 text-[10px] font-semibold text-slate-500 flex items-center space-x-1 bg-amber-50 border border-amber-200 text-amber-800 px-2.5 py-1.5 rounded-lg">
                    <i data-lucide="info" class="w-3.5 h-3.5 shrink-0 text-amber-600"></i>
                    <span>Geser tabel ke kanan untuk melihat rincian bulan Jan - Des.</span>
                </div>

                <!-- POIN 3: CONTAINER TABEL DENGAN STICKY FIRST COLUMN (FIT DI HP) -->
                <div id="monthly-table-container" class="overflow-x-auto rounded-xl border border-slate-200 shadow-inner">
                </div>
            </div>
        </div>

