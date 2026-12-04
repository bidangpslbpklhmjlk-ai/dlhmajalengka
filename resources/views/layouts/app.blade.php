{{-- Layout utama aplikasi SIPERIT: meta/aset, kerangka navigasi, dan script runtime. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @php
        $assetUrl = static function (string $path): string {
            $absolutePath = public_path($path);

            return asset($path).'?v='.(is_file($absolutePath) ? filemtime($absolutePath) : '0');
        };
        $canonicalUrl = 'https://ritasisampah.vercel.app/';
        $pageTitle = 'Sistem Rekapitulasi Pengangkutan Sampah (SIPERIT)';
        $pageDescription = 'SIPERIT SAMPAH adalah sistem pencatatan dan pengelolaan ritasi sampah Dinas Lingkungan Hidup Kabupaten Majalengka.';
        $isAdmin = auth()->user()?->isAdmin() ?? false;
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
    <link rel="stylesheet" href="{{ $assetUrl('assets/css/tailwind.min.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@1.79.0/dist/umd/lucide.min.js"></script>
    <link rel="stylesheet" href="{{ $assetUrl('assets/css/style.css') }}">
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col selection:bg-blue-600 selection:text-white">

    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[300] focus:bg-white focus:text-blue-700 focus:px-4 focus:py-2 focus:rounded-lg focus:ring-2 focus:ring-blue-600">Lewati ke konten utama</a>

    <!-- PAGE LOADING: spinner putar terpusat, menutupi konten sampai data siap. -->
    <div id="app-loading-skeleton" role="status" aria-live="polite" aria-busy="true"
         class="fixed inset-0 z-[200] bg-slate-50 flex flex-col items-center justify-center gap-5 transition-opacity duration-300 ease-out">
        <img src="{{ $assetUrl('images/logo-dlh.webp') }}"
             alt="Logo Dinas Lingkungan Hidup Majalengka"
             width="256" height="86" fetchpriority="high"
             class="w-16 h-16 sm:w-20 sm:h-20 object-contain select-none">
        <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full border-4 border-slate-200 border-t-blue-600 animate-spin" aria-hidden="true"></div>
        <p data-loading-status class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.2em] text-slate-600">
            Memuat data terbaru...
        </p>
    </div>

    <!-- HEADER NAVIGATION -->
    <header class="bg-gradient-to-r from-slate-950 via-blue-950 to-slate-950 text-white sticky top-0 z-30 shadow-md border-b-2 border-blue-600">
        <div class="max-w-7xl mx-auto px-2.5 sm:px-6 lg:px-8 h-16 sm:h-16 flex items-center justify-between gap-1.5 sm:gap-2">
            
            <!-- Logo Aplikasi -->
            <div class="flex items-center space-x-1.5 sm:space-x-3 group select-none shrink-0">
                <a href="{{ $isAdmin ? route('app.admin.users') : route('app.user.dashboard') }}"@if(! $isAdmin) onclick="return handleUserPageLink(event, 'analytics')"@endif aria-label="{{ $isAdmin ? 'Kembali ke Manajemen Akun' : 'Kembali ke Dashboard' }}" class="relative items-center justify-center cursor-pointer rounded-xl focus-visible:ring-2 focus-visible:ring-blue-600">
                    <img 
                        src="{{ $assetUrl('images/logo-dlh.webp') }}" 
                        alt="Logo Dinas Lingkungan Hidup Majalengka"
                        width="256" height="86"
                        class="w-20 h-20 sm:w-32 sm:h-32 object-contain transition-transform duration-300 ease-in-out hover:scale-110 cursor-pointer"
                    >
                </a>
            </div>
            
            <!-- Foto Profil -->
            <div class="flex items-center space-x-1.5 sm:space-x-3">
                <div class="flex items-center space-x-1 sm:space-x-2 pl-1.5 sm:pl-3 border-l border-slate-700">
                    <button onclick="openProfileModal()" aria-label="Buka pengaturan profil akun" class="flex items-center space-x-1 sm:space-x-2 bg-slate-800 hover:bg-slate-700 p-1 sm:p-1.5 pr-1.5 sm:pr-2 rounded-full border border-slate-700 transition-all cursor-pointer focus-visible:ring-2 focus-visible:ring-blue-500">
                        <img id="nav-user-photo" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" alt="Foto profil pengguna" class="w-6 h-6 sm:w-7 sm:h-7 center rounded-full object-cover border border-blue-500">
                        <span id="nav-user-name" class="text-[11px] sm:text-xs font-bold text-slate-200 max-w-[70px] sm:max-w-[100px] truncate hidden sm:inline-block"></span>
                    </button>

                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main id="main-content" tabindex="-1" class="flex-1 max-w-7xl w-full mx-auto px-3 sm:px-6 lg:px-8 pt-2 pb-2 space-y-4">
        <h1 class="sr-only">Dashboard Sistem Pencatatan dan Pengelolaan Ritasi Sampah</h1>
        <div id="toast" role="status" aria-live="polite" class="fixed bottom-5 right-5 z-50 transform translate-y-20 opacity-0 transition-all duration-300 pointer-events-none">
            <div class="bg-slate-800 text-white px-4 py-3 rounded-xl shadow-xl flex items-center space-x-3 border border-slate-700">
                <div class="text-blue-400" aria-hidden="true">
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                </div>
                <p id="toast-message" class="text-sm font-medium">Pesan notifikasi...</p>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="bg-white border-b border-slate-200 sticky top-16 z-20 shadow-sm">
            <div class="max-w-7xl mx-auto px-2 sm:px-6 lg:px-8 flex space-x-3 sm:space-x-6 overflow-x-auto no-scrollbar" role="group" aria-label="Navigasi bagian dashboard">
                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('app.admin.users') }}"@if(request()->routeIs('app.admin.users')) aria-current="page"@endif class="pb-3 pt-3 px-2 font-bold text-xs sm:text-sm border-b-2 {{ request()->routeIs('app.admin.users') ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' }} flex items-center space-x-1.5 sm:space-x-2 transition-all cursor-pointer whitespace-nowrap">
                        <i data-lucide="users" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Manajemen Akun</span>
                    </a>
                    <a href="{{ route('app.admin.armada') }}"@if(request()->routeIs('app.admin.armada')) aria-current="page"@endif class="pb-3 pt-3 px-2 font-bold text-xs sm:text-sm border-b-2 {{ request()->routeIs('app.admin.armada') ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' }} flex items-center space-x-1.5 sm:space-x-2 transition-all cursor-pointer whitespace-nowrap">
                        <i data-lucide="truck" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Manajemen Armada</span>
                    </a>
                    <a href="{{ route('app.admin.monitoring') }}"@if(request()->routeIs('app.admin.monitoring')) aria-current="page"@endif class="pb-3 pt-3 px-2 font-bold text-xs sm:text-sm border-b-2 {{ request()->routeIs('app.admin.monitoring') ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' }} flex items-center space-x-1.5 sm:space-x-2 transition-all cursor-pointer whitespace-nowrap">
                        <i data-lucide="activity" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Monitoring Operasional</span>
                    </a>
                @else
                    <a href="{{ route('app.user.dashboard') }}"@if(request()->routeIs('app.user.dashboard')) aria-current="page"@endif onclick="return handleUserPageLink(event, 'analytics')" id="tab-btn-analytics" class="pb-3 pt-3 px-2 font-bold text-xs sm:text-sm border-b-2 {{ request()->routeIs('app.user.dashboard') ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' }} flex items-center space-x-1.5 sm:space-x-2 transition-all cursor-pointer whitespace-nowrap">
                        <i data-lucide="layout-dashboard" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('app.user.form') }}"@if(request()->routeIs('app.user.form')) aria-current="page"@endif onclick="return handleUserPageLink(event, 'form')" id="tab-btn-form" class="pb-3 pt-3 px-2 font-bold text-xs sm:text-sm border-b-2 {{ request()->routeIs('app.user.form') ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' }} flex items-center space-x-1.5 sm:space-x-2 transition-all cursor-pointer whitespace-nowrap">
                        <i data-lucide="pen-tool" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Form Input Periode</span>
                    </a>
                    <a href="{{ route('app.user.riwayat') }}"@if(request()->routeIs('app.user.riwayat')) aria-current="page"@endif onclick="return handleUserPageLink(event, 'history')" id="tab-btn-history" class="pb-3 pt-3 px-2 font-bold text-xs sm:text-sm border-b-2 {{ request()->routeIs('app.user.riwayat') ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' }} flex items-center space-x-1.5 sm:space-x-2 transition-all cursor-pointer whitespace-nowrap">
                        <i data-lucide="history" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Riwayat Periode</span>
                        <span id="history-count" class="bg-slate-100 text-slate-600 text-[10px] font-extrabold px-2 py-0.5 rounded-full">0</span>
                    </a>
                    <a href="{{ route('app.user.akumulasi') }}"@if(request()->routeIs('app.user.akumulasi')) aria-current="page"@endif onclick="return handleUserPageLink(event, 'monthly')" id="tab-btn-monthly" class="pb-3 pt-3 px-2 font-bold text-xs sm:text-sm border-b-2 {{ request()->routeIs('app.user.akumulasi') ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' }} flex items-center space-x-1.5 sm:space-x-2 transition-all cursor-pointer whitespace-nowrap">
                        <i data-lucide="calendar-range" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Akumulasi</span>
                    </a>
                @endif
            </div>
        </div>
@yield('content')
    </main>
@include('partials.modals')
    <script src="{{ $assetUrl('assets/js/utils.js') }}"></script>
    <script src="{{ $assetUrl('assets/js/notification.js') }}"></script>
    <script src="{{ $assetUrl('assets/js/startup-runtime.js') }}"></script>
    <script src="{{ $assetUrl('assets/js/state.js') }}"></script>
    <!-- Rute aplikasi SIPERIT (base URL aman utk root maupun subdirektori) -->
    <script>
        window.SIPERIT_ROUTES = {
            app: '{{ url('/') }}',
            login: '{{ url('login') }}',
            api: '{{ url('api') }}'
        };
        window.SIPERIT_USER_PAGES = {
            analytics: '{{ route('app.user.dashboard') }}',
            form: '{{ route('app.user.form') }}',
            history: '{{ route('app.user.riwayat') }}',
            monthly: '{{ route('app.user.akumulasi') }}'
        };
        window.SIPERIT_ACTIVE_PAGE = '{{ $activeUserPage ?? '' }}';
        window.SIPERIT_AUTH = @json([
            'id' => auth()->id(),
            'role' => auth()->user()?->role,
        ]);
    </script>
    <script src="{{ $assetUrl('assets/js/auth.js') }}"></script>
    <script src="{{ $assetUrl('assets/js/api.js') }}"></script>
    <script src="{{ $assetUrl('assets/js/monthly.js') }}"></script>
    <script src="{{ $assetUrl('assets/js/analytics.js') }}"></script> 
    <script src="{{ $assetUrl('assets/js/app.js') }}"></script>       
    <script src="{{ $assetUrl('assets/js/table.js') }}"></script>
    <script src="{{ $assetUrl('assets/js/armada.js') }}"></script>
    <script src="{{ $assetUrl('assets/js/periode.js') }}"></script>
    <script src="{{ $assetUrl('assets/js/export.js') }}"></script>
    @stack('scripts')
</body>
</html>
