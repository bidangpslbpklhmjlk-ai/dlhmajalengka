{{--
    Sidebar admin (dibuat otomatis dari config/admin_menu.php).
    Pemakaian: @include('Admin.partials.sidebar', ['active' => 'berita'])
    Letakkan topbar mobile lewat @include('Admin.partials.topbar') tepat setelah <body>.
--}}
@php
    $active   = $active ?? '';
    $menuGrup = \App\Support\AdminMenu::withCounts();

    $adminSidebar      = Auth::guard('admin')->user();
    $jumlahNotifikasi  = $adminSidebar
        ? \App\Models\AdminNotifikasi::jumlahBelumDibaca($adminSidebar)
        : 0;
@endphp

<nav id="adminSidebar" tabindex="-1" class="col-md-3 col-lg-2 offcanvas-md offcanvas-start sidebar p-3 shadow">

    <div class="offcanvas-header d-md-none border-bottom border-white border-opacity-25 pb-3 mb-2">
        <div class="d-flex align-items-center gap-2">
            <img src="{{ asset('assets/img/logo-dlh-1.png') }}" alt="Logo DLH" style="height: 36px; background-color:white;">
            <h6 class="offcanvas-title fw-bold text-white mb-0">Menu Admin</h6>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Tutup"></button>
    </div>

    <div class="text-center mb-3 pt-2 d-none d-md-block">
        <div class="logo-box d-inline-flex align-items-center justify-content-center rounded-3 p-2 mb-2 shadow-sm">
            <img src="{{ asset('assets/img/logo-dlh-1.png') }}" alt="Logo DLH Majalengka" class="img-fluid">
        </div>
        <h6 class="fw-bold mb-0 text-white">Admin DLH Majalengka</h6>
        <small class="text-white-50" style="font-size: 0.75rem;">Panel Administrator</small>
    </div>

    <hr class="border-white border-opacity-25 my-2 d-none d-md-block">

    <div class="offcanvas-body d-flex flex-column p-0">
        <ul class="nav flex-column gap-1 flex-grow-1">

            <li class="nav-item">
                <a href="{{ route('admin.dashboard') }}" class="nav-link {{ $active === 'dashboard' ? 'active' : '' }}">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.notifikasi.index') }}" class="nav-link {{ $active === 'notifikasi' ? 'active' : '' }}">
                    <i class="bi bi-bell me-2"></i> Notifikasi
                    @if ($jumlahNotifikasi > 0)
                        <span class="badge rounded-pill text-bg-danger ms-auto">{{ $jumlahNotifikasi }}</span>
                    @endif
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.akun-saya') }}" class="nav-link {{ $active === 'akun-saya' ? 'active' : '' }}">
                    <i class="bi bi-person-circle me-2"></i> Akun Saya
                </a>
            </li>

            @if ($adminSidebar && $adminSidebar->isSuperAdmin())
                <li class="nav-item">
                    <a href="{{ route('admin.kelola-akun.index') }}" class="nav-link {{ in_array($active, ['kelola-akun', 'kelola-akun-form'], true) ? 'active' : '' }}">
                        <i class="bi bi-people-gear me-2"></i> Kelola Akun Admin
                    </a>
                </li>
            @endif

            @foreach ($menuGrup as $grupKey => $grup)
                @php
                    $grupAktif = collect($grup['items'])->contains('key', $active);
                    $tunggal   = count($grup['items']) === 1;
                @endphp

                @if ($tunggal)
                    @php $item = $grup['items'][0]; @endphp
                    <li class="nav-item">
                        <a href="{{ route($item['route']) }}" class="nav-link {{ $active === $item['key'] ? 'active' : '' }}">
                            <i class="bi {{ $grup['icon'] }} me-2"></i> {{ $grup['label'] }}
                            <span class="badge rounded-pill menu-count ms-auto">{{ $item['jumlah'] }}</span>
                        </a>
                    </li>
                @else
                    <li class="nav-item">
                        <button class="btn-toggle" type="button" data-bs-toggle="collapse"
                                data-bs-target="#menu-{{ $grupKey }}"
                                aria-expanded="{{ $grupAktif ? 'true' : 'false' }}">
                            <span><i class="bi {{ $grup['icon'] }} me-2"></i> {{ $grup['label'] }}</span>
                        </button>
                        <div class="collapse {{ $grupAktif ? 'show' : '' }}" id="menu-{{ $grupKey }}">
                            <ul class="sub-menu nav flex-column mt-1">
                                @foreach ($grup['items'] as $item)
                                    <li>
                                        <a href="{{ route($item['route']) }}" class="nav-link {{ $active === $item['key'] ? 'active' : '' }}">
                                            <i class="bi bi-dot"></i> <span class="flex-grow-1">{{ $item['label'] }}</span>
                                            <span class="badge rounded-pill menu-count ms-2">{{ $item['jumlah'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </li>
                @endif
            @endforeach

        </ul>

        <hr class="border-white border-opacity-25 my-3">

        <form action="{{ route('admin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-light text-primary-dlh fw-semibold w-100 btn-sm py-2 d-flex align-items-center justify-content-center gap-2 shadow-sm">
                <i class="bi bi-box-arrow-right"></i> Logout
            </button>
        </form>
    </div>
</nav>
