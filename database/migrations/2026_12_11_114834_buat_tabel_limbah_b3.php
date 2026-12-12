<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pelaporan limbah B3 industri (diinput petugas DLH).
 * Format baku: satu baris transaksi = satu kejadian masuk ke TPS atau keluar (diserahkan).
 * Sisa di TPS dihitung sistem: saldo awal + masuk - keluar. Semua jumlah dalam kg.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_limbah_b3', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->nullable()->index();
            $t->string('nama', 200);
            $t->unsignedSmallInteger('masa_simpan_hari')->nullable();
            $t->timestamps();
        });

        Schema::create('pengelola_lb3', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 200)->unique();
            $t->string('peran', 100)->nullable(); // pengangkut / pengumpul / pengolah / pemanfaat
            $t->timestamps();
        });

        Schema::create('lb3_laporan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('industri_id')->constrained('industri')->restrictOnDelete();
            $t->unsignedSmallInteger('tahun');
            $t->unsignedTinyInteger('triwulan');
            $t->string('status', 10)->default('draft'); // draft | final
            $t->text('catatan')->nullable();
            $t->timestamps();
            $t->unique(['industri_id', 'tahun', 'triwulan']);
        });

        Schema::create('lb3_saldo_awal', function (Blueprint $t) {
            $t->id();
            $t->foreignId('laporan_id')->constrained('lb3_laporan')->cascadeOnDelete();
            $t->foreignId('jenis_limbah_id')->constrained('jenis_limbah_b3')->restrictOnDelete();
            $t->decimal('jumlah_kg', 14, 3);
            $t->timestamps();
            $t->unique(['laporan_id', 'jenis_limbah_id']);
        });

        Schema::create('lb3_transaksi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('laporan_id')->constrained('lb3_laporan')->cascadeOnDelete();
            $t->foreignId('jenis_limbah_id')->constrained('jenis_limbah_b3')->restrictOnDelete();
            $t->string('arah', 6); // masuk | keluar
            $t->date('tanggal');
            $t->string('sumber', 150)->nullable();
            $t->decimal('jumlah_kg', 14, 3);
            $t->foreignId('pengelola_id')->nullable()->constrained('pengelola_lb3')->nullOnDelete();
            $t->string('no_dokumen', 150)->nullable();
            $t->string('keterangan', 255)->nullable();
            $t->timestamps();
            $t->index(['laporan_id', 'tanggal']);
        });

        Schema::create('lb3_lampiran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('laporan_id')->constrained('lb3_laporan')->cascadeOnDelete();
            $t->string('nama_asli', 255);
            $t->string('path', 255);
            $t->unsignedInteger('ukuran')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lb3_lampiran');
        Schema::dropIfExists('lb3_transaksi');
        Schema::dropIfExists('lb3_saldo_awal');
        Schema::dropIfExists('lb3_laporan');
        Schema::dropIfExists('pengelola_lb3');
        Schema::dropIfExists('jenis_limbah_b3');
    }
};