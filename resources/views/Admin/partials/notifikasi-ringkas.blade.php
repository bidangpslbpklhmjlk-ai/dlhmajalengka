@php
    $adminNotifikasi = Auth::guard('admin')->user();
    $daftarNotifikasi = $adminNotifikasi
        ? \App\Models\AdminNotifikasi::untukAdmin($adminNotifikasi)->take(5)->get()
        : collect();
@endphp

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white border-0 d-flex align-items-center justify-content-between py-3">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-bell me-2"></i> Notifikasi Terbaru
        </h2>
        <a href="{{ route('admin.notifikasi.index') }}" class="small text-decoration-none">
            Lihat semua <i class="bi bi-arrow-right"></i>
        </a>
    </div>
    <div class="list-group list-group-flush">
        @forelse ($daftarNotifikasi as $item)
            <div class="list-group-item d-flex justify-content-between align-items-start gap-3 px-3 py-2">
                <div class="min-w-0">
                    <a href="{{ $item->link }}" class="text-decoration-none text-dark">
                        {{ $item->judul }}
                    </a>
                    <div class="small text-muted">
                        {{ $item->pemohon ?: 'Pemohon' }}
                        &middot; {{ optional($item->created_at)->diffForHumans() ?: '-' }}
                    </div>
                </div>
                @if ($adminNotifikasi && ! $item->dibacaOleh($adminNotifikasi))
                    <span class="badge text-bg-danger mt-1">Baru</span>
                @endif
            </div>
        @empty
            <div class="list-group-item text-muted small py-3">
                Belum ada notifikasi permohonan masuk.
            </div>
        @endforelse
    </div>
</div>
