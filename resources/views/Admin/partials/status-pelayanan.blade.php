{{--
    Penanda status pelayanan: Selesai / Belum.
    Pemakaian: @include('Admin.partials.status-pelayanan', ['item' => $item, 'jenis' => 'adiwiyata'])
--}}
@php
    $selesai = ($item->status ?? null) === 'Selesai';
    $judulAksi = $selesai ? 'Tandai belum selesai' : 'Tandai sudah selesai';
@endphp

<div class="d-flex align-items-center justify-content-center gap-2">
    @if ($selesai)
        <span class="badge rounded-pill text-bg-success">
            <i class="bi bi-check2-circle me-1"></i> Selesai
        </span>
    @else
        <span class="badge rounded-pill text-bg-warning text-dark">
            <i class="bi bi-hourglass-split me-1"></i> Belum
        </span>
    @endif

    <form action="{{ route('admin.status-pelayanan.update', ['jenis' => $jenis, 'id' => $item->getKey()]) }}" method="POST" class="d-inline mb-0">
        @csrf
        <input type="hidden" name="status" value="{{ $selesai ? 'Pending' : 'Selesai' }}">
        <button type="submit"
                class="btn btn-sm btn-outline-{{ $selesai ? 'secondary' : 'success' }} px-2"
                title="{{ $judulAksi }}"
                aria-label="{{ $judulAksi }}">
            <i class="bi {{ $selesai ? 'bi-arrow-counterclockwise' : 'bi-check2' }}"></i>
        </button>
    </form>
</div>
