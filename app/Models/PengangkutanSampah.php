<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class PengangkutanSampah extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'pengangkutan_sampah';
    
    protected $fillable = [
        'nama_pemohon', 
        'no_hp', 
        'email', 
        'alamat', 
        'surat_permohonan'
    ];
}
