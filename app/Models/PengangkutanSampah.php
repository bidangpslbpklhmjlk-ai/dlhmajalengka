<?php

namespace App\Models;

use App\Models\Concerns\NotifikasiLayanan;
use MongoDB\Laravel\Eloquent\Model;

class PengangkutanSampah extends Model
{
    use NotifikasiLayanan;

    protected $connection = 'mongodb';
    protected $table = 'pengangkutan_sampah';
    
    protected $fillable = [
        'nama_pemohon', 
        'no_hp', 
        'email', 
        'alamat', 
        'surat_permohonan',
        'status',
    ];
}
