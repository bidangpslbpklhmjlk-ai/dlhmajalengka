<?php

namespace App\Models;

// PENTING: Gunakan namespace dari paket MongoDB, bukan milik Illuminate
use MongoDB\Laravel\Eloquent\Model; 

class Post extends Model
{
    protected $connection = 'mongodb'; // Memastikan model ini lari ke MongoDB
    protected $collection = 'pengaduan';   // Nama 'table' atau collection di MongoDB
    
      protected $fillable = [
        'nama', 
        'isi_pengaduan', 
        'bukti_foto', 
        'lokasi', 
        'keterangan'
    ];
}