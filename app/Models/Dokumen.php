<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use MongoDB\Laravel\Eloquent\Model;

class Dokumen extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'dokumen';

    // Pilihan kategori (dipakai form admin dan filter halaman publik)
    public const KATEGORI = [
        'Peraturan',
        'Laporan',
        'Rencana Kerja',
        'SOP',
        'Formulir',
        'Pengumuman',
        'Lainnya',
    ];

    protected $fillable = [
        'judul',
        'nomor',
        'kategori',
        'tahun',
        'keterangan',
        'file',        // path di disk 'local' (storage/app/private/dokumen/...)
        'ekstensi',    // pdf, docx, xlsx, ...
        'ukuran',      // dalam byte
        'unduhan',     // jumlah unduhan
    ];

    protected function casts(): array
    {
        return [
            'tahun'   => 'integer',
            'ukuran'  => 'integer',
            'unduhan' => 'integer',
        ];
    }

    public function isPdf(): bool
    {
        return $this->ekstensi === 'pdf';
    }

    // Ukuran file yang mudah dibaca, contoh: "2,4 MB"
    protected function ukuranFormat(): Attribute
    {
        return Attribute::get(function () {
            $b = (int) $this->ukuran;
            if ($b >= 1048576) {
                return number_format($b / 1048576, 1, ',', '.') . ' MB';
            }
            return number_format(max($b, 1) / 1024, 0, ',', '.') . ' KB';
        });
    }

    // Kelas ikon Font Awesome sesuai jenis file
    protected function ikon(): Attribute
    {
        return Attribute::get(fn () => match ($this->ekstensi) {
            'pdf'          => 'fa-file-pdf',
            default        => 'fa-file',
        });
    }

    // Kelas ikon Bootstrap Icons + warna, dipakai di halaman admin
    protected function biIkon(): Attribute
    {
        return Attribute::get(fn () => match ($this->ekstensi) {
            'pdf'          => 'bi-file-earmark-pdf ico-pdf',
            default        => 'bi-file-earmark ico-other',
        });
    }

    // Kelas warna ikon (diatur di dokumen.css)
    protected function ikonWarna(): Attribute
    {
        return Attribute::get(fn () => match ($this->ekstensi) {
            'pdf'          => 'dk-pdf',
            default        => 'dk-other',
        });
    }
}
