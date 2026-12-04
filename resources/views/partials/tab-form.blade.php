{{-- Bagian tab input periode: ringkasan, kontrol, dan tabel ritasi harian. --}}
        <!-- SECTION 1: FORM INPUT PERIODE AKTIF -->
        <div id="section-form" class="hidden space-y-4 sm:space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
                <!-- Input Periode Panel -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-sm border border-slate-200/80 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center space-x-2 text-slate-500 text-xs font-semibold uppercase tracking-wider mb-2">
                            <i data-lucide="calendar" class="w-4 h-4 text-blue-600"></i>
                            <span>Pengaturan Periode Data</span>
                        </div>
                        <label for="periode-input" class="block text-xs sm:text-sm font-medium text-slate-700 mb-1">Nama / Tanggal Periode</label>
                        <input type="text" id="periode-input" oninput="updatePeriodeTitle(this)" placeholder="CONTOH: SENIN, 02 NOVEMBER 2026" class="w-full px-3 py-2 sm:px-3.5 sm:py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold uppercase focus:ring-2 focus:ring-blue-500 focus:bg-white focus:outline-none transition-all">
                        
                        <!-- Container Tombol Catat Kedatangan Armada (Di bawah nama periode) -->
                        <div id="btn-catat-kedatangan-container" class="mt-3 pt-3 border-t border-slate-200/80">
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2 action-save-period-btn hidden">
                        <button onclick="saveCurrentPeriod()" class="w-full flex items-center justify-center space-x-1.5 px-4 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md transition-all transform active:scale-95 cursor-pointer" title="Simpan perubahan periode ini">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Simpan Perubahan Periode</span>
                        </button>
                    </div>
                </div>

                <!-- Live Statistics Summary -->
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                    <div class="bg-blue-600 rounded-2xl p-4 text-white shadow-md flex flex-col justify-between relative overflow-hidden">
                        <div class="absolute -right-2 -bottom-2 opacity-10 text-white">
                            <i data-lucide="truck" class="w-20 h-20 sm:w-24 sm:h-24"></i>
                        </div>
                        <div>
                            <span class="text-[11px] sm:text-xs font-semibold text-blue-50 uppercase tracking-wider">Total Ritasi Periode Ini</span>
                            <div class="text-2xl sm:text-3xl font-black mt-1" id="stat-total-rit">0 <span class="text-base font-normal text-blue-50">RIT</span></div>
                        </div>
                        <p class="text-[11px] sm:text-xs text-blue-50/90 mt-2 font-medium">Dari seluruh armada aktif</p>
                    </div>

                    <div class="bg-white rounded-2xl p-4 text-white shadow-sm flex flex-col justify-between relative overflow-hidden border border-slate-200">
                        <div class="absolute -right-2 -bottom-2 opacity-15 text-blue-400">
                            <i data-lucide="scale" class="w-20 h-20 sm:w-24 sm:h-24"></i>
                        </div>
                        <div>
                            <span class="text-[11px] sm:text-xs font-semibold text-blue-700 uppercase tracking-wider">Total Tonase Periode Ini</span>
                            <div class="text-2xl sm:text-3xl font-black text-blue-700 mt-1" id="stat-total-tonase">0.0 <span class="text-base font-black text-blue-700">TON</span></div>
                        </div>
                        <p class="text-[11px] sm:text-xs text-slate-500 mt-2 font-medium">Dari seluruh armada aktif</p>
                    </div>

                    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80 flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <span class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider">Armada Beroperasi</span>
                                <span class="text-xs font-black text-blue-600 bg-blue-50 px-2 py-0.5 rounded-lg border border-blue-100" id="stat-active-trucks">0</span>
                            </div>
                            <div class="mt-2 space-y-1 text-xs" id="stat-category-breakdown">
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-2 font-medium">Unit armada yang terisi data ritasi</p>
                    </div>
                </div>
            </div>

            <!-- Controls: Search & Reset -->
            <div class="bg-white p-3 sm:p-4 rounded-2xl shadow-sm border border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 sm:gap-4">
                <div class="relative w-full sm:w-72">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-3 text-slate-400"></i>
                    <input type="text" id="search-input" aria-label="Cari nomor polisi atau sopir" onkeyup="filterTable()" placeholder="Cari Nopol atau Sopir..." class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                </div>

                <div class="flex items-center space-x-2 w-full sm:w-auto justify-end">
                    <button onclick="resetCurrentFormWithConfirmation()" class="action-reset-period-btn hidden flex items-center space-x-1 px-3 py-2 text-xs font-medium text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition-colors cursor-pointer" title="Kosongkan Form">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        <span>Reset Form</span>
                    </button>
                </div>
            </div>

            <!-- Main Input Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                <div class="p-3.5 sm:p-4 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                    <div class="flex items-center space-x-1.5 sm:space-x-2">
                        <i data-lucide="clipboard-list" class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600"></i>
                        <h2 class="font-bold text-xs sm:text-sm text-slate-800">Formulir Input Data Ritasi & Sumber Sampah</h2>
                    </div>
                    <span class="text-[10px] sm:text-xs text-slate-500 font-medium" id="editing-indicator">Penginputan Baru</span>
                </div>

                <div class="w-full">
                    <table class="w-full text-left border-collapse" id="rekap-table">
                        <thead>
                            <tr class="bg-slate-100/80 text-slate-700 text-xs font-bold tracking-wider uppercase border-b border-slate-200">
                                <th class="py-2.5 px-2 sm:py-3 sm:px-4 border-r border-slate-200">Armada & Sopir</th>
                                <th class="py-2.5 px-2 sm:py-3 sm:px-4 border-r border-slate-200">Sumber Sampah (Lokasi / Jalur)</th>
                                <th class="py-2.5 px-1 sm:py-3 sm:px-4 text-center border-r border-slate-200">Ritasi (RIT)</th>
                                <th class="py-2.5 px-1 sm:py-3 sm:px-4 text-center border-r border-slate-200 bg-emerald-100 text-slate-700">TONASE (TON)</th>
                                <th class="py-2.5 px-1 sm:py-3 sm:px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="table-body" class="divide-y divide-slate-200 text-xs sm:text-sm">
                        </tbody>
                        <tfoot id="table-foot" class="bg-slate-900 text-white font-bold text-xs sm:text-sm">
                        </tfoot>
                    </table>
                </div>

                <div class="p-3 sm:p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="text-[10px] sm:text-xs text-slate-500 font-medium">
                        Setiap kedatangan mobil yang disimpan akan menambah jumlah ritasi dan tonase.
                    </div>
                    <div class="flex items-center space-x-2 w-full sm:w-auto justify-end">
                        <button onclick="resetCurrentFormWithConfirmation()" type="button" class="action-reset-period-btn hidden flex items-center justify-center space-x-1 px-3 py-2 text-xs font-semibold text-red-600 hover:text-red-800 hover:bg-red-50 bg-white border border-slate-200 rounded-xl transition-all cursor-pointer">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            <span>Reset Form</span>
                        </button>
                        <button onclick="saveCurrentPeriod()" type="button" class="action-save-period-btn hidden flex-1 sm:flex-none flex items-center justify-center space-x-2 px-5 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md transition-all transform active:scale-95 cursor-pointer">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Simpan Perubahan Periode</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

