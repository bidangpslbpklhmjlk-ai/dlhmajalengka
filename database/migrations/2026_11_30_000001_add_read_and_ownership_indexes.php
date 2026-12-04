<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Definisi index tambahan untuk pembacaan dan kepemilikan data.
     *
     * @return list<array{name: string, table: string, columns: list<string>}>
     */
    private function indexes(): array
    {
        return [
            ['name' => 'audit_logs_created_at_index', 'table' => 'audit_logs', 'columns' => ['created_at']],
            ['name' => 'audit_logs_action_index', 'table' => 'audit_logs', 'columns' => ['action']],
            ['name' => 'audit_logs_target_type_target_id_index', 'table' => 'audit_logs', 'columns' => ['target_type', 'target_id']],
            ['name' => 'ritasi_transactions_period_id_user_id_index', 'table' => 'ritasi_transactions', 'columns' => ['period_id', 'user_id']],
            ['name' => 'ritasi_sources_transaction_id_user_id_index', 'table' => 'ritasi_sources', 'columns' => ['transaction_id', 'user_id']],
        ];
    }

    /**
     * Menambahkan index secara aditif tanpa mengubah data atau relasi.
     */
    public function up(): void
    {
        foreach ($this->indexes() as $index) {
            if (Schema::hasIndex($index['table'], $index['name'])) {
                continue;
            }

            Schema::table($index['table'], fn (Blueprint $table) => $table->index($index['columns'], $index['name']));
        }
    }

    /**
     * Menghapus hanya index yang benar-benar "milik" migrasi ini.
     *
     * Index audit_logs juga didefinisikan migrasi pembuat tabel, jadi
     * menghapusnya di sini akan merusak index saat rollback batch terakhir.
     */
    public function down(): void
    {
        foreach ($this->indexes() as $index) {
            if (str_starts_with($index['name'], 'audit_logs_')) {
                continue;
            }

            if (! Schema::hasIndex($index['table'], $index['name'])) {
                continue;
            }

            Schema::table($index['table'], fn (Blueprint $table) => $table->dropIndex($index['name']));
        }
    }
};
