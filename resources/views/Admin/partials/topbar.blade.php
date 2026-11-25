{{-- Topbar khusus HP/tablet kecil: tombol pembuka sidebar --}}
<header class="mobile-topbar navbar sticky-top d-md-none px-3 py-2 shadow-sm">
    <div class="d-flex align-items-center gap-2">
        <img src="{{ asset('assets/img/logo-dlh-1.png') }}" alt="Logo DLH" class="topbar-logo">
        <div class="lh-1 text-white">
            <span class="fw-bold d-block" style="font-size: 0.9rem;">Admin DLH Majalengka</span>
            <small class="text-white-50" style="font-size: 0.7rem;">Panel Administrator</small>
        </div>
    </div>
    <button class="btn btn-light btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Buka Menu">
        <i class="bi bi-list fs-5 text-primary-dlh"></i>
    </button>
</header>
