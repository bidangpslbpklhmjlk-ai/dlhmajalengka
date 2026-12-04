{{-- Bagian modal global: dialog tambah/edit armada, profil, konfirmasi, dan pesan peringatan. --}}

    <!-- AREA MODAL GLOBAL -->

    <!-- 1. POP-UP MODAL FORM INPUT KEDATANGAN ARMADA TPA -->
    <div id="modal-armada" role="dialog" aria-modal="true" aria-label="Catat kedatangan armada sampah" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[999] flex items-center justify-center p-3 sm:p-4 hidden">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-slate-100 relative">
            <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-4">
                <h3 class="font-bold text-base sm:text-lg text-slate-800">CATAT KEDATANGAN ARMADA SAMPAH (TPA)</h3>
                <button type="button" data-dialog-close onclick="toggleModalAddArmada(false)" aria-label="Tutup dialog" class="text-slate-500 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form id="form-armada" onsubmit="handleSaveArmada(event)" class="space-y-3 sm:space-y-4">
                <input type="hidden" id="armada-id">

                <div>
                    <label for="armada-tanggal" class="block text-xs font-bold text-slate-600 uppercase mb-1">Hari & Tanggal Input</label>
                    <input type="date" id="armada-tanggal" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold focus:ring-2 focus:ring-blue-500 focus:outline-none" required>
                </div>

                <div>
                    <label for="armada-kategori" class="block text-xs font-bold text-slate-600 uppercase mb-1">Kategori Kendaraan</label>
                    <select id="armada-kategori" onchange="handleCategoryChange(this.value)" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold focus:ring-2 focus:ring-blue-500 focus:outline-none" required>
                        <option value="">MEMUAT KATEGORI...</option>
                    </select>
                </div>

                <div id="container-jenis-armada" class="hidden">
                    <label for="armada-jenis" class="block text-xs font-bold text-blue-700 uppercase mb-1">Jenis Armada / Kendaraan</label>
                    <input type="text" id="armada-jenis" placeholder="CONTOH: PICKUP / TRUK TRONTON / TOSA" oninput="this.value = this.value.toUpperCase()" class="w-full px-3 py-2 bg-blue-50 border border-blue-300 rounded-xl text-xs sm:text-sm font-semibold uppercase focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>

                <div id="container-armada-nopol-select">
                    <label for="armada-nopol-select" class="block text-xs font-bold text-slate-600 uppercase mb-1">Nomor Polisi (NOPOL)</label>
                    <select id="armada-nopol-select" onchange="handleNopolSelectChange(this)" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </select>
                </div>

                <div id="container-armada-nopol-input" class="hidden">
                    <label for="armada-nopol" class="block text-xs font-bold text-slate-600 uppercase mb-1">Nomor Polisi (NOPOL)</label>
                    <input type="text" id="armada-nopol" placeholder="CONTOH: E 8175 U" oninput="this.value = this.value.toUpperCase()" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold uppercase focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>

                <div>
                    <label for="armada-sopir" class="block text-xs font-bold text-slate-600 uppercase mb-1">Nama Sopir</label>
                    <input type="text" id="armada-sopir" placeholder="CONTOH: SOLEH" oninput="this.value = this.value.toUpperCase()" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold uppercase focus:ring-2 focus:ring-blue-500 focus:outline-none" required>
                </div>

                <div>
                    <label for="armada-sumber" class="block text-xs font-bold text-slate-600 uppercase mb-1">Asal / Sumber Sampah</label>
                    <input type="text" id="armada-sumber" placeholder="CONTOH: PASAR CIGASONG, PERUMAHAN, DLL" oninput="this.value = this.value.toUpperCase()" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold uppercase focus:ring-2 focus:ring-blue-500 focus:outline-none" required>
                </div>

                <div>
                    <label for="armada-tonase" class="block text-xs font-bold text-slate-600 uppercase mb-1">Tonase Sampah (TON)</label>
                    <input type="number" step="0.1" min="0" id="armada-tonase" placeholder="2.5" class="w-full px-3 py-2 bg-white border border-blue-300 font-bold text-emerald-700 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none" required>
                </div>

                <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="toggleModalAddArmada(false)" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-all cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md transition-all cursor-pointer flex items-center space-x-1.5">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>SIMPAN KEDATANGAN (+1 RIT)</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 1B. POP-UP MODAL FORM EDIT ARMADA (HANYA NOPOL DAN NAMA SOPIR BERUPA DROPDOWN) -->
    <div id="modal-edit-armada" role="dialog" aria-modal="true" aria-label="Edit data armada" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[999] flex items-center justify-center p-3 sm:p-4 hidden">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-slate-100 max-h-[92vh] overflow-y-auto relative">
            <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-4">
                <div class="flex items-center space-x-2 text-blue-600">
                    <i data-lucide="edit-3" class="w-5 h-5"></i>
                    <h3 class="font-bold text-base sm:text-lg text-slate-800">EDIT DATA ARMADA</h3>
                </div>
                <button type="button" data-dialog-close onclick="closeEditArmadaModal()" aria-label="Tutup dialog" class="text-slate-500 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form onsubmit="handleSaveEditArmada(event)" class="space-y-4">
                <input type="hidden" id="edit-armada-cat-idx">
                <input type="hidden" id="edit-armada-truck-idx">

                <div>
                    <label for="edit-armada-nopol-select" class="block text-xs font-bold text-slate-700 uppercase mb-1">Nomor Polisi (NOPOL)</label>
                    <select id="edit-armada-nopol-select" onchange="handleEditNopolChange(this)" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold focus:ring-2 focus:ring-blue-500 focus:outline-none" required>
                    </select>
                </div>

                <div>
                    <label for="edit-armada-sopir" class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Sopir</label>
                    <input type="text" id="edit-armada-sopir" placeholder="CONTOH: IRMAN MURJANI" oninput="this.value = this.value.toUpperCase()" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold uppercase focus:ring-2 focus:ring-blue-500 focus:outline-none" required>
                </div>

                <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeEditArmadaModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-all cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md transition-all cursor-pointer flex items-center space-x-1.5">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Simpan Perubahan Armada</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
        
    <!-- 2. Modal Export Excel -->
    <div id="modal-export-year" role="dialog" aria-modal="true" aria-label="Export rekap tahunan" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[999] flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-sm w-full p-5 sm:p-6 shadow-2xl border border-slate-100 relative">
            <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-4">
                <div class="flex items-center space-x-2 text-blue-600">
                    <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                    <h3 class="font-bold text-base text-slate-800">EXPORT REKAP TAHUNAN</h3>
                </div>
                <button type="button" data-dialog-close onclick="toggleModalExportYear(false)" aria-label="Tutup dialog" class="text-slate-500 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            
            <div class="space-y-4">
                <p class="text-xs text-slate-500">Pilih tahun periode yang ingin Anda ekspor ke dalam 1 file Excel:</p>
                <div>
                    <label for="export-year-select" class="block text-xs font-bold text-slate-700 uppercase mb-1">PILIH TAHUN</label>
                    <select id="export-year-select" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-bold focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </select>
                </div>

                <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="toggleModalExportYear(false)" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-all cursor-pointer">Batal</button>
                    <button type="button" onclick="processExportYearlyExcel()" class="px-5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-500 rounded-xl shadow-md transition-all flex items-center space-x-1.5 cursor-pointer">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        <span>Download Excel</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Modal Edit Profil -->
    <div id="modal-edit-profile" role="dialog" aria-modal="true" aria-label="Pengaturan profil akun" class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-[999] flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto relative">
            <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-4">
                <h3 class="font-bold text-base text-slate-800 flex items-center space-x-2">
                    <i data-lucide="user-cog" class="w-5 h-5 text-blue-600"></i>
                    <span>Pengaturan Profil Akun</span>
                </h3>
                <button type="button" data-dialog-close onclick="closeProfileModal()" aria-label="Tutup dialog" class="text-slate-500 hover:text-slate-600 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>

            <form onsubmit="handleSaveProfile(event)" class="space-y-4">
                <div class="flex flex-col items-center justify-center">
                    <div class="relative group">
                        <img id="profile-preview-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" class="w-20 h-20 sm:w-24 sm:h-24 rounded-full object-cover border-4 border-blue-600 shadow-md">
                        <button type="button" onclick="openPhotoSourceChooser()" class="absolute bottom-0 right-0 bg-blue-600 hover:bg-blue-500 text-white p-2 rounded-full shadow-lg cursor-pointer transition-all" title="Ganti foto profil">
                            <i data-lucide="camera" class="w-4 h-4"></i>
                        </button>
                        {{-- Galeri --}}
                        <input type="file" id="input-profile-photo" aria-label="Pilih foto profil dari galeri" accept="image/png,image/jpeg,image/webp,image/gif" onchange="previewImageUpload(event)" class="hidden">
                        {{-- Fallback kamera perangkat bila getUserMedia tidak tersedia / ditolak --}}
                        <input type="file" id="input-profile-camera" aria-label="Ambil foto profil dengan kamera" accept="image/*" capture="user" onchange="previewImageUpload(event)" class="hidden">
                    </div>
                    <span class="text-[11px] text-slate-600 mt-2">Klik ikon kamera untuk memilih galeri atau mengambil foto</span>
                    <div class="flex flex-wrap justify-center gap-2 mt-2">
                        <button type="button" id="btn-retake-photo" onclick="openPhotoSourceChooser()" class="hidden px-3 py-1.5 text-[11px] font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg cursor-pointer">Ambil Ulang</button>
                        <button type="button" id="btn-cancel-photo" onclick="cancelSelectedProfilePhoto()" class="hidden px-3 py-1.5 text-[11px] font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-lg cursor-pointer">Batalkan Foto</button>
                    </div>
                    <p id="profile-photo-error" class="hidden mt-2 text-[11px] text-red-600 text-center"></p>
                </div>

                <div>
                    <label for="edit-fullname" class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Lengkap</label>
                    <input type="text" id="edit-fullname" required class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold uppercase focus:ring-2 focus:ring-blue-600 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="edit-email" class="block text-xs font-bold text-slate-700 uppercase mb-1">Email Aktif</label>
                        <input type="email" id="edit-email" required class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 focus:outline-none">
                    </div>
                    <div>
                        <label for="edit-phone" class="block text-xs font-bold text-slate-700 uppercase mb-1">No. HP / WhatsApp</label>
                        <input type="tel" id="edit-phone" required class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="edit-bio" class="block text-xs font-bold text-slate-700 uppercase mb-1">Deskripsi / Biografi Pribadi</label>
                    <textarea id="edit-bio" rows="3" placeholder="Tambahkan deskripsi..." class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-medium focus:ring-2 focus:ring-blue-600 focus:outline-none"></textarea>
                </div>

                <div class="border-t border-slate-100 pt-3">
                    <p class="text-[11px] text-slate-500">Perubahan kata sandi akun dilakukan oleh Administrator melalui menu Manajemen Akun.</p>
                </div>

                <div class="border-t border-slate-100 pt-3">
                    <button type="button" onclick="handleLogout()" class="w-full py-2.5 px-4 text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 border border-red-200 active:scale-[0.98] rounded-xl transition-all cursor-pointer flex items-center justify-center space-x-2">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        <span>Keluar / Logout Akun</span>
                    </button>
                </div>

                <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeProfileModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-500 rounded-xl shadow-md flex items-center space-x-1.5 cursor-pointer">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 3a. Pilihan sumber foto profil -->
    <div id="modal-photo-source" role="dialog" aria-modal="true" aria-label="Pilih sumber foto profil" class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-[1000] flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl border border-slate-100">
            <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-4">
                <h3 class="font-bold text-sm text-slate-800 flex items-center space-x-2">
                    <i data-lucide="image" class="w-4 h-4 text-blue-600"></i>
                    <span>Ganti Foto Profil</span>
                </h3>
                <button type="button" data-dialog-close onclick="closePhotoSourceChooser()" aria-label="Tutup dialog" class="text-slate-500 hover:text-slate-600 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div class="space-y-2">
                <button type="button" onclick="chooseGalleryPhoto()" class="w-full flex items-center space-x-3 px-4 py-3 text-left bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-blue-300 rounded-xl transition-all cursor-pointer">
                    <i data-lucide="images" class="w-5 h-5 text-blue-600"></i>
                    <span>
                        <span class="block text-xs font-bold text-slate-800">Pilih dari Galeri</span>
                        <span class="block text-[11px] text-slate-500">Ambil foto yang sudah tersimpan di perangkat</span>
                    </span>
                </button>
                <button type="button" onclick="startCameraCapture()" class="w-full flex items-center space-x-3 px-4 py-3 text-left bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-blue-300 rounded-xl transition-all cursor-pointer">
                    <i data-lucide="camera" class="w-5 h-5 text-blue-600"></i>
                    <span>
                        <span class="block text-xs font-bold text-slate-800">Ambil Foto dengan Kamera</span>
                        <span class="block text-[11px] text-slate-500">Buka kamera untuk mengambil foto langsung</span>
                    </span>
                </button>
            </div>
            <div class="flex justify-end pt-4 border-t border-slate-100 mt-4">
                <button type="button" onclick="closePhotoSourceChooser()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl cursor-pointer">Batal</button>
            </div>
        </div>
    </div>

    <!-- 3b. Kamera + preview sebelum dipakai -->
    <div id="modal-camera-capture" role="dialog" aria-modal="true" aria-label="Ambil foto profil" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-[1001] flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl border border-slate-100">
            <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-4">
                <h3 class="font-bold text-sm text-slate-800 flex items-center space-x-2">
                    <i data-lucide="camera" class="w-4 h-4 text-blue-600"></i>
                    <span>Ambil Foto Profil</span>
                </h3>
                <button type="button" data-dialog-close onclick="cancelCameraCapture()" aria-label="Tutup dialog" class="text-slate-500 hover:text-slate-600 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>

            <div class="relative bg-slate-900 rounded-xl overflow-hidden aspect-[4/3] flex items-center justify-center">
                <video id="camera-video" autoplay playsinline muted class="w-full h-full object-cover"></video>
                <canvas id="camera-canvas" class="hidden w-full h-full object-cover"></canvas>
            </div>
            <p id="camera-error" class="hidden mt-3 text-[11px] text-red-600 leading-relaxed"></p>

            <div class="flex flex-wrap justify-end gap-2 pt-4 border-t border-slate-100 mt-4">
                <button type="button" id="btn-camera-fallback" onclick="useDeviceCameraFallback()" class="hidden px-3 py-2 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-xl cursor-pointer">Buka Kamera Perangkat / Galeri</button>
                <button type="button" id="btn-camera-shoot" onclick="captureCameraPhoto()" class="px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-500 rounded-xl shadow-md cursor-pointer flex items-center space-x-1.5">
                    <i data-lucide="camera" class="w-4 h-4"></i><span>Ambil Foto</span>
                </button>
                <button type="button" id="btn-camera-retake" onclick="startCameraCapture()" class="hidden px-4 py-2 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-xl cursor-pointer">Ambil Ulang</button>
                <button type="button" id="btn-camera-use" onclick="confirmCameraPhoto()" class="hidden px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 rounded-xl shadow-md cursor-pointer">Gunakan Foto</button>
                <button type="button" onclick="cancelCameraCapture()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl cursor-pointer">Batal</button>
            </div>
        </div>
    </div>

    <!-- 4. Modal Peringatan Unsaved -->
    <div id="modal-unsaved-warning" role="dialog" aria-modal="true" aria-label="Peringatan perubahan belum disimpan" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[999] flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-sm w-full p-5 sm:p-6 shadow-2xl border border-slate-100 relative">
            <div class="flex items-center space-x-3 text-amber-600 border-b border-slate-100 pb-3 mb-4">
                <div class="bg-amber-100 p-2 rounded-xl text-amber-600">
                    <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                </div>
                <h3 id="unsaved-warning-title" class="font-bold text-base text-slate-800">PERINGATAN MODE EDIT</h3>
            </div>
            
            <p id="unsaved-warning-message" class="text-xs text-slate-600 leading-relaxed mb-6">
                Anda sedang berada dalam Mode Edit Periode. Perubahan yang belum disimpan akan dibatalkan jika Anda berpindah menu. Yakin ingin beralih?
            </p>

            <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                <button type="button" data-dialog-close id="unsaved-warning-cancel" onclick="cancelWarningModalAction()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-all cursor-pointer">
                    Kembali ke Form
                </button>
                <button type="button" id="unsaved-warning-confirm" onclick="confirmUnsavedWarningAction()" class="px-4 py-2 text-xs font-bold text-white bg-red-600 hover:bg-red-700 rounded-xl shadow-md transition-all cursor-pointer">
                    Tinggalkan & Batalkan Edit
                </button>
            </div>
        </div>
    </div>

    <!-- 5. POP-UP MODAL KONFIRMASI PENUTUPAN PERIODE -->
    <div id="modal-confirm-close-period" role="dialog" aria-modal="true" aria-label="Konfirmasi penutupan periode" class="fixed inset-0 bg-slate-900/70 backdrop-blur-md z-[999] flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 relative text-center">
            
            <!-- Header Icon -->
            <div class="w-16 h-16 bg-blue-100 text-blue-600 rounded-3xl mx-auto mb-4 flex items-center justify-center shadow-inner">
                <i data-lucide="shield-check" class="w-8 h-8"></i>
            </div>

            <h3 class="font-black text-lg text-slate-900 mb-1">Konfirmasi Penutupan Periode</h3>
            <p class="text-xs text-slate-500 mb-4">Apakah Anda yakin ingin menyelesaikan dan menutup pencatatan ritasi untuk periode ini?</p>

            <!-- Box Ringkasan Rekap Harian -->
            <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200 text-left mb-6 space-y-2">
                <div class="text-xs font-bold text-slate-800 border-b border-slate-200 pb-2 flex justify-between items-center">
                    <span class="text-slate-500 uppercase">Periode:</span>
                    <span id="close-summary-title" class="text-blue-600 font-extrabold">-</span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-center pt-1">
                    <div class="bg-white p-2 rounded-xl border border-slate-100">
                        <span class="text-[9px] font-bold text-slate-600 block uppercase">TOTAL RIT</span>
                        <span id="close-summary-rit" class="font-black text-blue-600 text-xs sm:text-sm">0 RIT</span>
                    </div>
                    <div class="bg-white p-2 rounded-xl border border-slate-100">
                        <span class="text-[9px] font-bold text-slate-600 block uppercase">TONASE</span>
                        <span id="close-summary-tonase" class="font-black text-emerald-600 text-xs sm:text-sm">0.0 TON</span>
                    </div>
                    <div class="bg-white p-2 rounded-xl border border-slate-100">
                        <span class="text-[9px] font-bold text-slate-600 block uppercase">ARMADA</span>
                        <span id="close-summary-trucks" class="font-bold text-slate-800 text-xs sm:text-sm">0 Unit</span>
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="flex items-center space-x-3">
                <button type="button" data-dialog-close onclick="cancelClosePeriod()" class="flex-1 py-3 px-4 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all cursor-pointer">
                    Periksa Kembali
                </button>
                <button type="button" onclick="executeClosePeriod()" class="flex-1 py-3 px-4 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-lg shadow-blue-600/30 transition-all cursor-pointer flex items-center justify-center space-x-1.5">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    <span>Ya, Simpan & Tutup</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 7. POP-UP MODAL UCAPAN TERIMA KASIH & SUKSES -->
    <div id="modal-thankyou-period" role="dialog" aria-modal="true" aria-label="Periode berhasil disimpan" class="fixed inset-0 bg-slate-900/80 backdrop-blur-md z-[1000] flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 relative text-center">
            
            <!-- Icon Trophy / Sparkles -->
            <div class="w-20 h-20 bg-gradient-to-tr from-blue-600 to-indigo-500 text-white rounded-3xl mx-auto mb-4 flex items-center justify-center shadow-xl shadow-blue-500/30">
                <i data-lucide="trophy" class="w-10 h-10 animate-bounce"></i>
            </div>

            <h3 class="font-black text-xl text-slate-900 mb-1">Terima Kasih Atas Kerja Keras Anda!</h3>
            <p class="text-xs text-slate-600 leading-relaxed mb-4">
                Pencatatan ritasi harian telah berhasil ditutup dan disimpan secara resmi ke dalam Riwayat Periode.
            </p>

            <!-- Box Bukti Penyimpanan -->
            <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-2xl p-4 border border-blue-100 text-left mb-6">
                <div class="text-xs font-bold text-blue-900 mb-1.5 flex items-center space-x-1.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-blue-600"></i>
                    <span>Ringkasan Laporan Tersimpan</span>
                </div>
                <div class="text-[11px] text-slate-600 space-y-1 pl-5">
                    <div>Nama Periode: <strong id="thankyou-summary-title" class="text-slate-900">-</strong></div>
                    <div>Total Akumulasi: <strong id="thankyou-summary-rit" class="text-blue-600">-</strong> (<strong id="thankyou-summary-tonase" class="text-emerald-600">-</strong>)</div>
                    <div>Status Database: <span class="bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full text-[10px] font-bold">TERSIMPAN</span></div>
                </div>
            </div>

            <!-- Tombol Selesai -->
            <button type="button" onclick="finishPeriodAndReset()" class="w-full py-3.5 px-4 text-xs font-black text-white bg-blue-600 hover:bg-blue-700 rounded-2xl shadow-lg shadow-blue-600/30 transition-all cursor-pointer flex items-center justify-center space-x-2">
                <span>SELESAI & BUKA RIWAYAT</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    <!-- 8. MODAL ALERT GLOBAL (tema sama dengan login) -->
    <div id="modal-alert-custom" role="dialog" aria-modal="true" aria-label="Pemberitahuan" class="fixed inset-0 bg-slate-900/70 backdrop-blur-md flex items-center justify-center p-3 sm:p-4 hidden" style="z-index:1200;">
        <div class="bg-white rounded-2xl sm:rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-slate-100 text-center relative overflow-hidden transform transition-all max-h-[88vh] overflow-y-auto">
            <div id="alert-icon-container" class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl mx-auto mb-3 sm:mb-4 flex items-center justify-center shadow-lg bg-red-100 text-red-600">
                <i id="alert-icon" data-lucide="alert-triangle" class="w-6 h-6 sm:w-7 sm:h-7"></i>
            </div>
            <h3 id="alert-title" class="font-black text-base sm:text-lg text-slate-900 mb-1">Pemberitahuan</h3>
            <p id="alert-message" class="text-xs text-slate-600 font-medium leading-relaxed mb-4">Pesan akan ditampilkan di sini.</p>
            <div id="alert-details-box" class="hidden text-left bg-slate-50 border border-slate-200 p-3.5 rounded-2xl mb-5 text-xs text-slate-700 space-y-1.5">
                <p class="font-bold text-[11px] text-slate-500 uppercase tracking-wider mb-1">Detail</p>
                <ul id="alert-details-list" class="list-disc list-inside space-y-1 text-[11px] font-semibold text-red-600"></ul>
            </div>
            <button type="button" data-dialog-close onclick="closeCustomAlert()" class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl shadow-md transition-all cursor-pointer">
                SAYA MENGERTI
            </button>
        </div>
    </div>

    <!-- 9. MODAL KONFIRMASI AKSI (tema sama, mendukung konteks & catatan) -->
    <div id="modal-app-confirm" role="dialog" aria-modal="true" aria-label="Konfirmasi tindakan" class="fixed inset-0 bg-slate-900/70 backdrop-blur-md flex items-center justify-center p-3 sm:p-4 hidden" style="z-index:1210;">
        <div class="bg-white rounded-2xl sm:rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-slate-100 relative max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div class="flex items-start gap-3">
                    <div id="app-confirm-icon-container" class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-lg bg-amber-100 text-amber-600 shrink-0">
                        <i id="app-confirm-icon" data-lucide="alert-triangle" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                    </div>
                    <div>
                        <h3 id="app-confirm-title" class="font-black text-base sm:text-lg text-slate-900">Konfirmasi</h3>
                        <p id="app-confirm-message" class="text-xs text-slate-600 font-medium leading-relaxed mt-1">Pesan konfirmasi.</p>
                    </div>
                </div>
                <button type="button" onclick="window.SiperitDialog?.cancelConfirm()" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-100 shrink-0">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div id="app-confirm-details" class="hidden mb-4"></div>

            <div id="app-confirm-note-wrap" class="hidden mb-4">
                <label id="app-confirm-note-label" for="app-confirm-note" class="block text-[11px] sm:text-xs font-bold text-slate-700 uppercase mb-1">Catatan</label>
                <textarea id="app-confirm-note" rows="3" maxlength="500" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-medium focus:ring-2 focus:ring-blue-600 focus:bg-white focus:outline-none transition-all resize-none" placeholder="Tulis catatan..."></textarea>
                <p id="app-confirm-note-help" class="text-[11px] text-slate-500 mt-1 hidden"></p>
            </div>

            <div class="flex gap-2 pt-1">
                <button type="button" id="app-confirm-cancel-btn" onclick="window.SiperitDialog?.cancelConfirm()" class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition-all">Batal</button>
                <button type="button" id="app-confirm-submit-btn" onclick="window.SiperitDialog?.submitConfirm()" class="flex-1 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow-md transition-all">Konfirmasi</button>
            </div>
        </div>
    </div>

    <!-- Modular JS Scripts -->
