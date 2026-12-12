<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('industri', function (Blueprint $table) {
            $table->string('sektor', 100)->nullable()->after('nama');
            $table->string('jenis_industri', 100)->nullable()->after('sektor');
            $table->string('jenis_dokumen', 50)->nullable()->after('jenis_industri');
            $table->string('kbli', 150)->nullable()->after('jenis_dokumen');

            $table->string('pj1_nama', 150)->nullable()->after('telepon');
            $table->string('pj1_hp', 30)->nullable()->after('pj1_nama');
            $table->string('pj1_email', 150)->nullable()->after('pj1_hp');
            $table->string('pj2_nama', 150)->nullable()->after('pj1_email');
            $table->string('pj2_hp', 30)->nullable()->after('pj2_nama');
            $table->string('pj2_email', 150)->nullable()->after('pj2_hp');
        });
    }

    public function down(): void
    {
        Schema::table('industri', function (Blueprint $table) {
            $table->dropColumn([
                'sektor', 'jenis_industri', 'jenis_dokumen', 'kbli',
                'pj1_nama', 'pj1_hp', 'pj1_email',
                'pj2_nama', 'pj2_hp', 'pj2_email',
            ]);
        });
    }
};