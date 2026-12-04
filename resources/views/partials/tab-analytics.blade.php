{{-- Bagian tab analitik: filter, grafik, dan tabel rekap analitik. --}}
        <!-- SECTION 4: ANALISIS & GRAFIK RITASI -->
        <div id="section-analytics" class="space-y-4 sm:space-y-6">
            <div class="bg-gradient-to-r from-slate-900 via-blue-950 to-slate-900 rounded-3xl p-5 sm:p-6 text-white shadow-xl border border-slate-800 flex flex-col md:flex-row items-center justify-between gap-4 sm:gap-5 relative overflow-hidden">
                <div class="absolute right-0 top-0 translate-x-10 -translate-y-10 opacity-10 pointer-events-none text-white">
                    <i data-lucide="truck" class="w-48 h-48 sm:w-64 sm:h-64"></i>
                </div>
                
                <div class="flex items-center space-x-3 sm:space-x-4 relative z-10">
                    <div class="bg-blue-600/30 p-2.5 sm:p-3.5 rounded-2xl border border-blue-500/30 text-blue-400">
                        <i data-lucide="plus-circle" class="w-6 h-6 sm:w-8 sm:h-8"></i>
                    </div>
                    <div>
                        <h2 class="text-base sm:text-lg font-black tracking-wide">PENCATATAN RITASI HARIAN</h2>
                        <p class="text-[11px] sm:text-xs text-slate-300">Input cepat kedatangan armada sampah.</p>
                    </div>
                </div>

                <button onclick="quickStartTodayPeriod()" class="w-full md:w-auto px-5 sm:px-6 py-3 sm:py-3.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-500 active:scale-95 rounded-2xl shadow-lg shadow-blue-600/30 transition-all flex items-center justify-center space-x-2 cursor-pointer whitespace-nowrap relative z-10">
                    <i data-lucide="plus" class="w-4 h-4 stroke-[3]"></i>
                    <span>CATAT KEDATANGAN ARMADA</span>
                </button>
            </div>

            <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-sm border border-slate-200">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 flex items-center space-x-2">
                            <span>Filter & Analisis Data</span>
                        </h2>
                        <p class="text-xs text-slate-600">Pilih parameter untuk menampilkan data</p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <div>
                            <label for="analytics-filter-year" class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Tahun</label>
                            <select id="analytics-filter-year" aria-label="Tahun analisis" onchange="updateAnalyticsView()" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 focus:outline-none">
                            </select>
                        </div>

                        <div>
                            <label for="analytics-filter-month" class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Bulan</label>
                            <select id="analytics-filter-month" aria-label="Bulan analisis" onchange="updateAnalyticsView()" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 focus:outline-none">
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
                            <label for="analytics-filter-driver" class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Armada / Nopol</label>
                            <select id="analytics-filter-driver" aria-label="Armada atau nomor polisi analisis" onchange="updateAnalyticsView()" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 focus:outline-none">
                                <option value="">-- SEMUA MOBIL --</option>
                            </select>
                        </div>

                        <div class="flex items-end">
                            <button onclick="resetAnalyticsFilters()" class="w-full px-2.5 py-1.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl transition-all cursor-pointer flex items-center justify-center space-x-1">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                <span>Reset</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-[10px] sm:text-[11px] font-bold text-slate-600 uppercase tracking-wider">TOTAL RITASI</p>
                            <p id="analytics-total-rit" class="text-xl sm:text-2xl font-black text-blue-600 mt-1">0 RIT</p>
                        </div>
                        <div class="bg-blue-50 p-2.5 sm:p-3 rounded-2xl text-blue-600">
                            <i data-lucide="truck" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                        </div>
                    </div>
                    <p id="analytics-period-count" class="text-[11px] text-slate-500 mt-2 sm:mt-3 font-medium">Berdasarkan 0 Laporan Periode</p>
                </div>

                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-[10px] sm:text-[11px] font-bold text-slate-600 uppercase tracking-wider">TOTAL TONASE</p>
                            <p id="analytics-total-tonase" class="text-xl sm:text-2xl font-black text-emerald-600 mt-1">0.0 TON</p>
                        </div>
                        <div class="bg-emerald-50 p-2.5 sm:p-3 rounded-2xl text-emerald-600">
                            <i data-lucide="scale" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-2 sm:mt-3 font-medium">Akumulasi Berat Sampah</p>
                </div>

                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-[10px] sm:text-[11px] font-bold text-slate-600 uppercase tracking-wider">MOBIL TERAKTIF</p>
                            <p id="analytics-top-driver" class="text-sm sm:text-base font-extrabold text-slate-800 mt-1 truncate max-w-[140px]">-</p>
                        </div>
                        <div class="bg-amber-50 p-2.5 sm:p-3 rounded-2xl text-amber-600">
                            <i data-lucide="trophy" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                        </div>
                    </div>
                    <p id="analytics-top-driver-rit" class="text-[11px] text-slate-500 mt-2 sm:mt-3 font-medium">0 RITASI</p>
                </div>

                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-[10px] sm:text-[11px] font-bold text-slate-600 uppercase tracking-wider">RATA-RATA HARIAN</p>
                            <p id="analytics-avg-rit" class="text-xl sm:text-2xl font-black text-purple-600 mt-1">0 RIT</p>
                        </div>
                        <div class="bg-purple-50 p-2.5 sm:p-3 rounded-2xl text-purple-600">
                            <i data-lucide="calculator" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-2 sm:mt-3 font-medium">Rata-rata Pengangkutan</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
                <div class="lg:col-span-2 bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="font-bold text-xs sm:text-sm text-slate-800 flex items-center space-x-2">
                                <i data-lucide="truck" class="w-4 h-4 text-blue-600"></i>
                                <span>Jumlah Ritasi Sampah per Mobil</span>
                            </h3>
                            <p class="text-[11px] sm:text-xs text-slate-600">Total volume pengangkutan per unit armada</p>
                        </div>
                    </div>
                    <div class="h-56 sm:h-64 relative">
                        <canvas id="chart-driver-bar" role="img" aria-label="Grafik batang jumlah ritasi sampah per armada"></canvas>
                    </div>
                </div>

                <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="font-bold text-xs sm:text-sm text-slate-800 flex items-center space-x-2">
                                <i data-lucide="pie-chart" class="w-4 h-4 text-blue-600"></i>
                                <span>Persentase Kategori Armada</span>
                            </h3>
                            <p class="text-[11px] sm:text-xs text-slate-600">ARM ROLL, D TRUCK, APV</p>
                        </div>
                    </div>
                    <div class="h-56 sm:h-64 relative">
                        <canvas id="chart-category-pie" role="img" aria-label="Grafik persentase kategori armada"></canvas>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
                <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="font-bold text-xs sm:text-sm text-slate-800 flex items-center space-x-2">
                                <i data-lucide="trending-up" class="w-4 h-4 text-emerald-600"></i>
                                <span>Tonase Sampah per Bulan (TON)</span>
                            </h3>
                            <p class="text-[11px] sm:text-xs text-slate-600">Akumulasi tonase sampah Januari - Desember</p>
                        </div>
                    </div>
                    <div class="h-56 sm:h-64 relative">
                        <canvas id="chart-monthly-tonase-bar" role="img" aria-label="Grafik batang tonase sampah per bulan"></canvas>
                    </div>
                </div>

                <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="font-bold text-xs sm:text-sm text-slate-800 flex items-center space-x-2">
                                <i data-lucide="calendar" class="w-4 h-4 text-purple-600"></i>
                                <span id="daily-tonase-title">Tonase Sampah Harian per Bulan (TON)</span>
                            </h3>
                            <p id="daily-tonase-subtitle" class="text-[11px] sm:text-xs text-slate-600">Pilih bulan di filter atas untuk melihat rincian harian</p>
                        </div>
                    </div>
                    <div class="h-56 sm:h-64 relative">
                        <canvas id="chart-daily-tonase-bar" role="img" aria-label="Grafik batang tonase sampah harian"></canvas>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-3.5 sm:p-4 bg-slate-900 text-white font-bold text-xs uppercase flex justify-between items-center">
                    <span>RINCIAN PERIODE LAPORAN TERSARING</span>
                    <button id="analytics-sort-btn" onclick="toggleAnalyticsTableSort()" class="p-1.5 hover:bg-slate-800 text-blue-400 hover:text-blue-300 rounded-lg transition-all cursor-pointer flex items-center space-x-1" title="Mode: Urut Tanggal 1 - Akhir Bulan">
                        <i id="analytics-sort-icon" data-lucide="list-filter" class="w-4 h-4"></i>
                    </button>
                </div>


                <div class="overflow-x-auto">
                    <div id="analytics-empty-state" class="flex flex-col items-center justify-center py-8 sm:py-10 px-4 bg-slate-50 text-center">
                        <div class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center mb-3">
                            <i data-lucide="filter" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                        </div>
                        <h4 class="font-bold text-slate-700 text-xs sm:text-sm">Rincian Periode Belum Ditampilkan</h4>
                        <p class="text-[11px] sm:text-xs text-slate-600 mt-1 max-w-md">Silakan pilih bulan tertentu pada filter di atas untuk menampilkan rincian laporan periode tersaring ini.</p>
                    </div>

                    <table id="analytics-table" class="w-full text-center border-collapse text-xs hidden">
                        <thead>
                            <tr class="bg-slate-200 text-black font-bold uppercase tracking-wider border-b border-slate-300">
                                <th class="py-2.5 px-3 border-r border-slate-300 w-12">NO</th>
                                <th class="py-2.5 px-4 border-r border-slate-300 text-left">NAMA PERIODE LAPORAN</th>
                                <th class="py-2.5 px-3 border-r border-slate-300">TANGGAL SIMPAN</th>
                                <th class="py-2.5 px-3 border-r border-slate-300 bg-blue-200 text-blue-700">TOTAL RITASI</th>
                                <th class="py-2.5 px-3 bg-emerald-200 text-emerald-700 font-black">TOTAL TONASE</th>
                            </tr>
                        </thead>
                        <tbody id="analytics-tbody" class="divide-y divide-slate-200">
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-900 text-white font-bold text-xs uppercase">
                                <td colspan="3" class="py-2.5 px-4 text-right">TOTAL KESELURUHAN :</td>
                                <td id="analytics-foot-rit" class="py-2.5 px-3 text-center text-blue-300 font-black border-r border-slate-800">0 RIT</td>
                                <td id="analytics-foot-tonase" class="py-2.5 px-3 text-center text-emerald-300 font-black bg-slate-950">0.0 TON</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
