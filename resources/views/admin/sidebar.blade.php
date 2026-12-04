{{-- Sidebar navigasi admin. Pemakaian: @include('admin.sidebar', ['aktif' => 'armada']) --}}
@php
    $menu = [
        'armada' => ['Data Armada', route('admin.armada.index')],
        'lokasi' => ['Lokasi Angkut', route('admin.lokasi.index')],
        'rute' => ['Rute Pengangkutan', route('admin.rute.index')],
        'rute-tambahan' => ['Rute Tambahan', route('admin.rute-tambahan.index')],
    ];
@endphp
<aside class="sidebar">
    <div class="brand">
        <img src="{{ asset('images/logo-dlh.jpg') }}" alt="Logo DLH Majalengka" class="brand-logo">
        <div class="brand-name">DLH MAJALENGKA</div>
    </div>
    <ul class="nav-menu">
        @foreach ($menu as $kunci => [$label, $alamat])
            <li><a href="{{ $alamat }}" @if (($aktif ?? '') === $kunci) class="active" aria-current="page" @endif>{{ $label }}</a></li>
        @endforeach
    </ul>
</aside>
