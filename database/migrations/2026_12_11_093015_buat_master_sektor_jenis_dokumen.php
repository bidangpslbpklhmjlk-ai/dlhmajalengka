<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sektor industri, jenis industri (turunan sektor), dan jenis dokumen lingkungan
 * dipindah dari teks bebas di tabel industri ke tabel master.
 * Data yang sudah ada dipindahkan otomatis; ID industri tidak berubah.
 */
return new class extends Migration
{
    private const SEKTOR = [
        'Fasilitas Pelayanan Kesehatan', 'Manufaktur', 'Agroindustri', 'Prasarana',
        'Jasa Pengelolaan Limbah B3', 'Pertambangan Energi dan Migas',
    ];

    private const DOKUMEN = ['AMDAL', 'RKL-RPL RINCI', 'UKL/UPL', 'SPPL', 'DELH', 'DPLH'];

    public function up(): void
    {
        Schema::create('sektor_industri', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 100)->unique();
            $t->timestamps();
        });

        Schema::create('jenis_industri', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sektor_industri_id')->constrained('sektor_industri')->restrictOnDelete();
            $t->string('nama', 100);
            $t->timestamps();
            $t->unique(['sektor_industri_id', 'nama']);
        });

        Schema::create('jenis_dokumen', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 50)->unique();
            $t->timestamps();
        });

        Schema::table('industri', function (Blueprint $t) {
            $t->foreignId('sektor_industri_id')->nullable()->after('nama')
                ->constrained('sektor_industri')->nullOnDelete();
            $t->foreignId('jenis_industri_id')->nullable()->after('sektor_industri_id')
                ->constrained('jenis_industri')->nullOnDelete();
            $t->foreignId('jenis_dokumen_id')->nullable()->after('jenis_industri_id')
                ->constrained('jenis_dokumen')->nullOnDelete();
        });

        // Isi awal master
        foreach (self::SEKTOR as $nama) {
            $this->idMaster('sektor_industri', ['nama' => $nama]);
        }
        foreach (self::DOKUMEN as $nama) {
            $this->idMaster('jenis_dokumen', ['nama' => $nama]);
        }

        // Pindahkan teks lama ke master
        if (Schema::hasColumn('industri', 'sektor')) {
            foreach (DB::table('industri')->orderBy('id')->get(['id', 'sektor', 'jenis_industri', 'jenis_dokumen']) as $i) {
                $sektor = $this->rapi($i->sektor);
                $jenis = $this->rapi($i->jenis_industri);
                $dokumen = $this->rapi($i->jenis_dokumen);

                $sektorId = $sektor ? $this->idMaster('sektor_industri', ['nama' => $sektor]) : null;

                DB::table('industri')->where('id', $i->id)->update([
                    'sektor_industri_id' => $sektorId,
                    // Jenis tanpa sektor tidak bisa dipetakan
                    'jenis_industri_id'  => ($sektorId && $jenis)
                        ? $this->idMaster('jenis_industri', ['sektor_industri_id' => $sektorId, 'nama' => $jenis])
                        : null,
                    'jenis_dokumen_id'   => $dokumen ? $this->idMaster('jenis_dokumen', ['nama' => $dokumen]) : null,
                ]);
            }

            Schema::table('industri', function (Blueprint $t) {
                $t->dropColumn(['sektor', 'jenis_industri', 'jenis_dokumen']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('industri', function (Blueprint $t) {
            $t->string('sektor', 100)->nullable()->after('nama');
            $t->string('jenis_industri', 100)->nullable()->after('sektor');
            $t->string('jenis_dokumen', 50)->nullable()->after('jenis_industri');
        });

        // Kembalikan nama dari master ke kolom teks
        $rows = DB::table('industri as i')
            ->leftJoin('sektor_industri as s', 's.id', '=', 'i.sektor_industri_id')
            ->leftJoin('jenis_industri as j', 'j.id', '=', 'i.jenis_industri_id')
            ->leftJoin('jenis_dokumen as d', 'd.id', '=', 'i.jenis_dokumen_id')
            ->get(['i.id', 's.nama as sektor', 'j.nama as jenis', 'd.nama as dokumen']);

        foreach ($rows as $r) {
            DB::table('industri')->where('id', $r->id)->update([
                'sektor'         => $r->sektor,
                'jenis_industri' => $r->jenis,
                'jenis_dokumen'  => $r->dokumen,
            ]);
        }

        Schema::table('industri', function (Blueprint $t) {
            $t->dropConstrainedForeignId('jenis_dokumen_id');
            $t->dropConstrainedForeignId('jenis_industri_id');
            $t->dropConstrainedForeignId('sektor_industri_id');
        });

        Schema::dropIfExists('jenis_dokumen');
        Schema::dropIfExists('jenis_industri');
        Schema::dropIfExists('sektor_industri');
    }

    /** Rapikan spasi; kosong jadi null */
    private function rapi($v): ?string
    {
        $v = trim(preg_replace('/\s+/u', ' ', (string) $v));

        return $v === '' || $v === '-' ? null : $v;
    }

    /** Ambil id master; buat kalau belum ada. Collation *_ci membuat "bengkel" = "Bengkel". */
    private function idMaster(string $tabel, array $kunci): int
    {
        $id = DB::table($tabel)->where($kunci)->value('id');

        return $id ?: DB::table($tabel)->insertGetId($kunci + ['created_at' => now(), 'updated_at' => now()]);
    }
};