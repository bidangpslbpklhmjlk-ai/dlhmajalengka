<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class TenagaKebersihan extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'tenaga_kebersihan';
    
    protected $fillable = [
        'nama_pemohon', 
        'no_hp', 
        'email', 
        'alamat', 
        'surat_permohonan'
    ];
}
