@php
    $current = $item->category ?? null;
    $currentParent = $item->parent_id ?? null;
@endphp
<div class="mb-3">
    <label class="form-label fw-semibold">Kategori Posisi</label>
    <select name="category" class="form-select js-category" required>
        @foreach(\App\Models\BaganStruktur::CATEGORIES as $value => $label)
            <option value="{{ $value }}" {{ $current === $value ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3 js-parent-wrap" style="{{ $current === 'fungsional_bidang' ? '' : 'display:none' }}">
    <label class="form-label fw-semibold">Berada di bawah Bidang</label>
    <select name="parent_id" class="form-select">
        <option value="">-- Pilih Kepala Bidang --</option>
        @foreach(($bidangs ?? collect()) as $b)
            <option value="{{ $b->_id }}" {{ (string) $currentParent === (string) $b->_id ? 'selected' : '' }}>
                {{ $b->position }} ({{ $b->name }})
            </option>
        @endforeach
    </select>
    <div class="form-text">Pilih Kepala Bidang yang membawahi fungsional ini.</div>
</div>
