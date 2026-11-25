{{-- Satu kotak jabatan: header = jabatan, isi = nama + NIP --}}
<div class="ob-node {{ $variant ?? '' }}">
    <div class="ob-node-head">{{ $item->position }}</div>
    <div class="ob-node-body">
        @if(!empty($item->photo))
             <img class="ob-photo" src="{{ asset('assets/img/' . $item->photo) }}" alt="{{ $item->name }}">
        @endif
        <div class="ob-name">{{ $item->name }}</div>
        <div class="ob-nip">NIP: {{ $item->nip }}</div>
    </div>
</div>
