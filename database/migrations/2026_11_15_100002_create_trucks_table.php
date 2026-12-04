<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mirror tabel trucks dari db_ritasi.sql.
// FK fk_trucks_category -> categories_truck.id ON DELETE RESTRICT ON UPDATE CASCADE.
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (Schema::hasTable('trucks')) {
            return;
        }

        Schema::create('trucks', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();
            $table->integer('category_id');
            $table->string('nopol', 15);
            $table->string('sopir', 100);
            $table->boolean('is_active')->default(true)->comment('1=Aktif Tampil di Dropdown, 0=Nonaktif');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index('category_id', 'fk_trucks_category');
            $table->foreign('category_id', 'fk_trucks_category')
                ->references('id')->on('categories_truck')
                ->onDelete('restrict')->onUpdate('cascade');
        });
    }

    /**
     * Membatalkan migrasi database.
     */
    public function down(): void
    {
        Schema::dropIfExists('trucks');
    }
};
