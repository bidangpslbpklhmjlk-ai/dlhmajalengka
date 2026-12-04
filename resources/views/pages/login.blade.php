{{-- Halaman login SIPERIT: form masuk dan modal yang berkaitan dengan akun. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @php
        $assetUrl = static function (string $path): string {
            $absolutePath = public_path($path);

            return asset($path).'?v='.(is_file($absolutePath) ? filemtime($absolutePath) : '0');
        };
        $canonicalUrl = 'https://ritasisampah.vercel.app/login';
        $pageTitle = 'Login - SIPERIT SAMPAH';
        $pageDescription = 'Masuk ke SIPERIT SAMPAH untuk mencatat dan mengelola ritasi sampah Dinas Lingkungan Hidup Kabupaten Majalengka.';
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="{{ $assetUrl('favicon.ico') }}">
    <!-- Tailwind CSS -->
    <link rel="stylesheet" href="{{ $assetUrl('assets/css/tailwind.min.css') }}">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@1.79.0/dist/umd/lucide.min.js"></script>
    <!-- Custom CSS (memuat .auth-bg, .glass-card, dan animasi yang dipakai halaman login) -->
    <link rel="stylesheet" href="{{ $assetUrl('assets/css/style.css') }}">
</head>
<body class="auth-bg min-h-screen flex items-center justify-center p-3 sm:p-4 selection:bg-white selection:text-black">

    <!-- CONTAINER UTAMA (DUAL PANEL GRID RESPONSIVE HP) -->
    <div class="max-w-4xl w-full glass-card rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-2 border border-slate-700/30 relative my-auto">
        
        <!-- PANEL KIRI: ANIMASI & ILUSTRASI (DESKTOP) -->
        <div class="bg-gradient-to-br from-blue-700 via-blue-800 to-slate-900 p-8 text-white flex-col justify-between relative overflow-hidden hidden md:flex">
            <div class="absolute -top-12 -left-12 w-40 h-40 bg-blue-500/30 rounded-full blur-2xl animate-pulse-slow"></div>
            <div class="absolute -bottom-10 -right-10 w-48 h-48 bg-sky-400/20 rounded-full blur-3xl animate-pulse-slow"></div>

            <div class="text-center relative z-10">
                <div class="inline-flex items-center space-x-2 bg-white/10 backdrop-blur-md px-3 py-1.5 rounded-full border border-white/20 mb-4">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <span class="text-[11px] font-bold tracking-wider uppercase">Sistem Resmi DLH Majalengka</span>
                </div>
                <h1 class="text-3xl font-black tracking-tight leading-snug">SIPERIT SAMPAH</h1>
                <p class="text-xs text-blue-100 mt-1">Sistem Pencatatan & Pengelolaan Ritasi Sampah</p>
            </div>

            <!-- ILUSTRASI TRUK ANIMASI -->
            <div class="my-8 text-center relative z-10">
                <div class="inline-block bg-white/10 p-6 rounded-3xl border border-white/20 shadow-2xl backdrop-blur-md">
                    <i data-lucide="truck" class="w-24 h-24 text-white stroke-[1.5] mx-auto animate-bounce"></i>
                </div>
                <div class="mt-4 space-y-1">
                    <p class="text-xs font-bold text-white uppercase tracking-widest">Pemantauan Real-Time</p>
                    <p class="text-[11px] text-slate-100">Akurat, Transparan, & Terintegrasi Digital</p>
                </div>
            </div>

            <div class="relative z-10 text-[10px] text-slate-250 border-t border-white/50 pt-4 flex justify-between items-center">
                <span>© 2026 Dinas Lingkungan Hidup Kab. Majalengka</span>
            </div>
        </div>

        <!-- PANEL KANAN: FORM LOGIN RIIL -->
        <div class="p-5 sm:p-8 lg:p-10 flex flex-col justify-between bg-white/95">
            <div>
                <!-- HEADER BRANDING MOBILE KHUSUS TAMPILAN HP (Poin 4) -->
                <div class="md:hidden mb-5 text-center bg-gradient-to-r from-slate-950 via-blue-950 to-slate-950 p-4 -mx-5 -mt-5 rounded-t-2xl border-b border-blue-600/40 text-white shadow-md">
                    <div class="inline-flex items-center space-x-1.5 bg-blue-600/30 px-2.5 py-0.5 rounded-full border border-blue-400/30 mb-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                        <span class="text-[9px] font-bold uppercase tracking-wider text-blue-200">DLH Kab. Majalengka</span>
                    </div>
                    <p class="text-lg font-black tracking-tight">SIPERIT SAMPAH</p>
                    <p class="text-[10px] text-slate-300">Sistem Pencatatan & Pengelolaan Ritasi Sampah</p>
                </div>

                <div class="flex items-center space-x-2.5 sm:space-x-3 mb-5 sm:mb-6">
                    <div class="bg-blue-600 p-2 sm:p-2.5 rounded-2xl text-white shadow-lg shadow-blue-600/30 shrink-0">
                        <i data-lucide="shield-check" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                    </div>
                    <div>
                        <h2 class="font-black text-lg sm:text-xl text-slate-900 tracking-tight">Selamat Datang</h2>
                        <p class="text-[11px] sm:text-xs text-slate-500">Masukkan email aktif dan kata sandi akun Anda</p>
                    </div>
                </div>

                <!-- FORM LOGIN -->
                <form onsubmit="handleLoginSubmit(event)" class="space-y-3.5 sm:space-y-4">
                    <div>
                        <label for="login-identifier" class="block text-[11px] sm:text-xs font-bold text-slate-700 uppercase mb-1">Email Aktif</label>
                        <div class="relative">
                            <i data-lucide="mail" class="w-4 h-4 absolute left-3.5 top-3.5 text-slate-400" aria-hidden="true"></i>
                            <input type="email" id="login-identifier" required placeholder="nama@domain.com" class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold focus:ring-2 focus:ring-blue-600 focus:bg-white focus:outline-none transition-all">
                        </div>
                    </div>

                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label for="login-password" class="block text-[11px] sm:text-xs font-bold text-slate-700 uppercase">Kata Sandi</label>
                            <button type="button" onclick="openForgotPasswordModal()" class="text-[11px] sm:text-xs font-semibold text-blue-600 hover:text-blue-700 hover:underline">Lupa kata sandi?</button>
                        </div>
                        <div class="relative">
                            <i data-lucide="lock" class="w-4 h-4 absolute left-3.5 top-3.5 text-slate-400" aria-hidden="true"></i>
                            <input type="password" id="login-password" required placeholder="••••••••" class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold focus:ring-2 focus:ring-blue-600 focus:bg-white focus:outline-none transition-all">
                            <button type="button" onclick="togglePasswordVisibility('login-password', 'eye-login')" aria-label="Tampilkan atau sembunyikan kata sandi login" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-700 p-0.5 focus:outline-none inline-flex items-center justify-center">
                                <i id="eye-login" data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-2.5 sm:py-3 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs sm:text-sm rounded-xl shadow-lg shadow-blue-600/30 transition-all transform active:scale-95 cursor-pointer flex items-center justify-center space-x-2">
                        <i data-lucide="log-in" class="w-4 h-4"></i>
                        <span>MASUK KE APLIKASI</span>
                    </button>
                </form>
            </div>

            <div class="mt-6 sm:mt-8 pt-3 sm:pt-4 border-t border-slate-200/80 text-center">
                <p class="text-[11px] sm:text-xs text-slate-500">Akun dibuat dan dikelola oleh Administrator. Hubungi admin jika belum memiliki akses.</p>
            </div>
        </div>
    </div>


    <!-- MODAL 5: POPUP PERINGATAN / ALERT PROFESIONAL -->
    <div id="modal-alert-custom" role="dialog" aria-modal="true" aria-label="Peringatan Keamanan" class="fixed inset-0 bg-slate-900/70 backdrop-blur-md z-[100] flex items-center justify-center p-3 sm:p-4 hidden">
        <div class="bg-white rounded-2xl sm:rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-slate-100 text-center relative overflow-hidden transform transition-all max-h-[88vh] overflow-y-auto">
            <!-- Icon Status Header -->
            <div id="alert-icon-container" class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl mx-auto mb-3 sm:mb-4 flex items-center justify-center shadow-lg bg-red-100 text-red-600">
                <i id="alert-icon" data-lucide="alert-triangle" class="w-6 h-6 sm:w-7 sm:h-7"></i>
            </div>

            <!-- Title & Description -->
            <h3 id="alert-title" class="font-black text-base sm:text-lg text-slate-900 mb-1">Peringatan Keamanan</h3>
            <p id="alert-message" class="text-xs text-slate-600 font-medium leading-relaxed mb-4">Pesan kesalahan akan ditampilkan di sini.</p>

            <!-- Container Rincian Detail Poin Kesalahan -->
            <div id="alert-details-box" class="hidden text-left bg-slate-50 border border-slate-200 p-3.5 rounded-2xl mb-5 text-xs text-slate-700 space-y-1.5">
                <p class="font-bold text-[11px] text-slate-500 uppercase tracking-wider mb-1">Persyaratan kata sandi belum terpenuhi:</p>
                <ul id="alert-details-list" class="list-disc list-inside space-y-1 text-[11px] font-semibold text-red-600">
                    <!-- Dynamic Items -->
                </ul>
            </div>

            <button type="button" data-dialog-close onclick="closeCustomAlert()" class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl shadow-md transition-all cursor-pointer">
                SAYA MENGERTI
            </button>
        </div>
    </div>

    <!-- MODAL: PERMINTAAN RESET KATA SANDI (CLOSED REGISTRATION) -->
    <div id="modal-forgot-password" role="dialog" aria-modal="true" aria-label="Permintaan reset kata sandi" class="fixed inset-0 bg-slate-900/70 backdrop-blur-md z-[100] flex items-center justify-center p-3 sm:p-4 hidden">
        <div class="bg-white rounded-2xl sm:rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-slate-100 relative max-h-[88vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-black text-base sm:text-lg text-slate-900">Lupa Kata Sandi?</h3>
                    <p class="text-[11px] sm:text-xs text-slate-500 mt-1">Akun dikelola Administrator. Permintaan Anda akan diteruskan ke admin.</p>
                </div>
                <button type="button" onclick="closeForgotPasswordModal()" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form onsubmit="handleForgotPasswordSubmit(event)" class="space-y-3">
                <div>
                    <label for="forgot-email" class="block text-[11px] sm:text-xs font-bold text-slate-700 uppercase mb-1">Email Akun <span class="text-red-500">*</span></label>
                    <input type="email" id="forgot-email" required placeholder="nama@domain.com" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold focus:ring-2 focus:ring-blue-600 focus:bg-white focus:outline-none transition-all">
                </div>
                <div>
                    <label for="forgot-phone" class="block text-[11px] sm:text-xs font-bold text-slate-700 uppercase mb-1">Nomor Telepon (opsional)</label>
                    <input type="text" id="forgot-phone" placeholder="Nomor yang terdaftar" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-semibold focus:ring-2 focus:ring-blue-600 focus:bg-white focus:outline-none transition-all">
                </div>
                <div>
                    <label for="forgot-note" class="block text-[11px] sm:text-xs font-bold text-slate-700 uppercase mb-1">Catatan (opsional)</label>
                    <textarea id="forgot-note" rows="2" maxlength="500" placeholder="Contoh: saya lupa kata sandi akun petugas" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-medium focus:ring-2 focus:ring-blue-600 focus:bg-white focus:outline-none transition-all resize-none"></textarea>
                </div>
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 text-[11px] text-slate-600">
                    Demi keamanan, respons akan ditampilkan secara umum. Jika akun terdaftar, permintaan akan diteruskan ke Administrator.
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="button" onclick="closeForgotPasswordModal()" class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition-all">Batal</button>
                    <button type="submit" id="forgot-submit-btn" class="flex-1 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow-md transition-all">Kirim Permintaan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script Autentikasi JS -->
    <!-- Rute aplikasi SIPERIT (base URL aman utk root maupun subdirektori) -->
    <script>
        window.SIPERIT_ROUTES = {
            app: '{{ url('/') }}',
            login: '{{ url('login') }}',
            api: '{{ url('api') }}'
        };
    </script>
    <script src="{{ $assetUrl('assets/js/auth.js') }}"></script>
    <script>
        if (window.lucide) lucide.createIcons();
    </script>

    <!-- LANDING LOADING SCREEN ANIMATION (NATIVE SVG ANIMATION - GUARANTEED WORKING) -->
    <div id="landing-loader" class="fixed inset-0 z-[99999] bg-white flex flex-col items-center justify-center p-4 text-slate-800 hidden opacity-100 transition-opacity duration-700 select-none overflow-hidden">
        
        <!-- Background Glow FX -->
        <div class="absolute w-96 h-96 bg-blue-500/10 rounded-full blur-3xl animate-pulse pointer-events-none"></div>
        
        <!-- Badge Branding -->
        <div class="inline-flex items-center space-x-2 bg-blue-50/90 backdrop-blur-md px-3.5 py-1.5 rounded-full border border-blue-200/80 mb-8 shadow-sm">
            <span class="w-2 h-2 rounded-full bg-blue-600 animate-ping"></span>
            <span class="text-[11px] font-extrabold tracking-widest uppercase text-blue-700">SIPERIT SAMPAH • DLH MAJALENGKA</span>
        </div>

        <!-- PANGGUNG ANIMASI TRUK SAMPAH -->
        <div class="relative w-full max-w-md h-40 flex items-end justify-center mb-6 overflow-visible">
            
            <div class="relative z-10 w-52 h-32 flex flex-col items-center">
                <svg viewBox="0 0 200 120" class="w-full h-full drop-shadow-[0_10px_12px_rgba(0,0,0,0.12)]">
                    
                    <!-- 1. ANIMASI ASAP KNALPOT (MELAYANG KE BELAKANG) -->
                    <!-- Asap 1 -->
                    <circle cx="15" cy="75" r="3" fill="#94a3b8">
                        <animateTransform attributeName="transform" type="translate" values="0 0; -30 -15" dur="0.7s" repeatCount="indefinite" />
                        <animate attributeName="opacity" values="0.8; 0" dur="0.7s" repeatCount="indefinite" />
                        <animate attributeName="r" values="3; 9" dur="0.7s" repeatCount="indefinite" />
                    </circle>
                    <!-- Asap 2 -->
                    <circle cx="15" cy="75" r="3" fill="#cbd5e1">
                        <animateTransform attributeName="transform" type="translate" values="0 0; -30 -15" dur="0.7s" begin="0.25s" repeatCount="indefinite" />
                        <animate attributeName="opacity" values="0.8; 0" dur="0.7s" begin="0.25s" repeatCount="indefinite" />
                        <animate attributeName="r" values="3; 10" dur="0.7s" begin="0.25s" repeatCount="indefinite" />
                    </circle>

                    <!-- 2. ANIMASI TRUK MANTUL (GROUP BODY UTAMA) -->
                    <g>
                        <!-- Perintah Animasi Mantul -->
                        <animateTransform attributeName="transform" type="translate" values="0 0; 0 -4; 0 -1; 0 0" keyTimes="0; 0.5; 0.8; 1" dur="0.5s" repeatCount="indefinite" />

                        <!-- Sorot Lampu Depan -->
                        <polygon points="160,75 200,65 200,95" fill="rgba(2, 132, 199, 0.25)" class="animate-pulse" />

                        <!-- Bak Sampah Belakang -->
                        <rect x="20" y="30" width="95" height="50" rx="4" fill="#2563eb" stroke="#1d4ed8" stroke-width="2"/>
                        <path d="M 20 30 L 35 15 L 105 15 L 115 30 Z" fill="#1d4ed8" />
                        <line x1="30" y1="45" x2="105" y2="45" stroke="#93c5fd" stroke-width="3" stroke-dasharray="8 4"/>
                        <text x="40" y="62" fill="#ffffff" font-size="9" font-weight="900" font-family="sans-serif" letter-spacing="1">DLH TPA</text>

                        <!-- Kepala Kabin Truk -->
                        <path d="M 115 40 L 145 40 L 165 60 L 165 80 L 115 80 Z" fill="#f1f5f9" stroke="#cbd5e1" stroke-width="1.5"/>
                        <path d="M 140 45 L 158 60 L 140 60 Z" fill="#0284c7"/>

                        <!-- Lampu Bumper -->
                        <rect x="163" y="72" width="5" height="6" fill="#ef4444" rx="1"/>
                        <rect x="163" y="64" width="5" height="6" fill="#fbbf24" rx="1"/>

                        <!-- 3. ANIMASI RODA BERPUTAR (RODA 1 - BELAKANG KIRI) -->
                        <g>
                            <animateTransform attributeName="transform" type="rotate" from="0 45 82" to="360 45 82" dur="0.3s" repeatCount="indefinite" />
                            <circle cx="45" cy="82" r="13" fill="#1e293b" stroke="#64748b" stroke-width="2"/>
                            <circle cx="45" cy="82" r="6" fill="#cbd5e1"/>
                            <line x1="45" y1="69" x2="45" y2="95" stroke="#1e293b" stroke-width="2"/>
                            <line x1="32" y1="82" x2="58" y2="82" stroke="#1e293b" stroke-width="2"/>
                        </g>

                        <!-- ANIMASI RODA BERPUTAR (RODA 2 - BELAKANG KANAN) -->
                        <g>
                            <animateTransform attributeName="transform" type="rotate" from="0 75 82" to="360 75 82" dur="0.3s" repeatCount="indefinite" />
                            <circle cx="75" cy="82" r="13" fill="#1e293b" stroke="#64748b" stroke-width="2"/>
                            <circle cx="75" cy="82" r="6" fill="#cbd5e1"/>
                            <line x1="75" y1="69" x2="75" y2="95" stroke="#1e293b" stroke-width="2"/>
                            <line x1="62" y1="82" x2="88" y2="82" stroke="#1e293b" stroke-width="2"/>
                        </g>

                        <!-- ANIMASI RODA BERPUTAR (RODA 3 - DEPAN) -->
                        <g>
                            <animateTransform attributeName="transform" type="rotate" from="0 145 82" to="360 145 82" dur="0.3s" repeatCount="indefinite" />
                            <circle cx="145" cy="82" r="13" fill="#1e293b" stroke="#64748b" stroke-width="2"/>
                            <circle cx="145" cy="82" r="6" fill="#cbd5e1"/>
                            <line x1="145" y1="69" x2="145" y2="95" stroke="#1e293b" stroke-width="2"/>
                            <line x1="132" y1="82" x2="158" y2="82" stroke="#1e293b" stroke-width="2"/>
                        </g>
                    </g>

                    <!-- 4. ANIMASI JALANAN BERGERAK -->
                    <line x1="0" y1="98" x2="200" y2="98" stroke="#cbd5e1" stroke-width="3" />
                    <line x1="0" y1="98" x2="200" y2="98" stroke="#2563eb" stroke-width="3" stroke-dasharray="12 12">
                        <animate attributeName="stroke-dashoffset" from="0" to="24" dur="0.25s" repeatCount="indefinite" />
                    </line>
                </svg>
            </div>
        </div>

        <!-- TEKS STATUS & PROGRESS BAR -->
        <div class="w-full max-w-xs space-y-2 text-center">
            <div class="flex justify-between items-center text-xs font-bold px-1">
                <span id="loader-status-text" class="text-slate-600 font-medium animate-pulse">Memverifikasi Akses Akun...</span>
                <span id="loader-percentage" class="text-blue-600 font-mono font-black text-sm">0%</span>
            </div>

            <div class="w-full bg-slate-100 h-3 rounded-full p-0.5 border border-slate-200 shadow-inner overflow-hidden">
                <div id="loader-progress-bar" class="h-full bg-gradient-to-r from-blue-600 via-indigo-500 to-blue-500 rounded-full w-0 transition-all duration-300 ease-out shadow-[0_0_8px_rgba(37,99,235,0.4)]"></div>
            </div>
        </div>
    </div>
</body>
</html>