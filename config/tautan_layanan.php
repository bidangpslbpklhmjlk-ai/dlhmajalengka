<?php

/*
 * Tautan keluar yang dipakai di beberapa halaman. Bisa diubah lewat file .env
 * tanpa menyentuh kode.
 */
return [
    'oss'   => env('LINK_OSS', 'https://oss.go.id'),
    'amdal' => env('LINK_AMDAL', 'https://amdalnet.kemenlh.go.id/#/'),

    // Tombol "Sampaikan Pengaduan" di beranda. Bawaan: WhatsApp pengaduan DLH
    // (nomor dari Buku Menu Standar Pelayanan, Bab II). Boleh diganti alamat formulir pengaduan.
    'pengaduan' => env('LINK_PENGADUAN', 'https://wa.me/62882002252707?text=Halo%20DLH%20Majalengka%2C%20saya%20ingin%20menyampaikan%20pengaduan.'),
];
