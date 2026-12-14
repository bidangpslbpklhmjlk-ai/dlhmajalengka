{{--
    Tab pemisah Neraca Sampah: Non B3 (sampah) dan Limbah B3.
    Pakai: @include('admin.neraca-sampah._tab-jenis', ['aktif' => 'nonb3'])        (atau 'b3')
    Kalau ada $industri (halaman satu industri), tab membuka halaman industri yang sama di sisi lain.
--}}
@php
    $aktif = $aktif ?? 'nonb3';
    $industriId = isset($industri) && $industri instanceof \App\Models\Industri ? $industri->id : null;
    $tabJenis = [
        'nonb3' => [
            'label' => 'Sampah Non B3',
            'url'   => $industriId ? route('admin.neraca-sampah.industri', $industriId) : route('admin.neraca-sampah.index'),
        ],
        'b3' => [
            'label' => 'Limbah B3',
            'url'   => $industriId ? route('admin.neraca-sampah.b3.industri', $industriId) : route('admin.neraca-sampah.b3.index'),
        ],
    ];
@endphp
<div class="flex gap-1 border-b border-slate-200">
    @foreach($tabJenis as $kunci => $t)
        <a href="{{ $t['url'] }}"
           class="px-5 py-2.5 text-sm font-medium -mb-px border-b-2 transition-colors {{ $aktif === $kunci ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            {{ $t['label'] }}
        </a>
    @endforeach
</div>