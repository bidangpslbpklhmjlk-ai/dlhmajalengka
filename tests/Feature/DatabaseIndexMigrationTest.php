<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Pengujian migrasi index tambahan tanpa mengubah kepemilikan atau relasi.
 */
class DatabaseIndexMigrationTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, list<string>> */
    private const EXPECTED_INDEXES = [
        'audit_logs' => [
            'audit_logs_created_at_index',
            'audit_logs_action_index',
            'audit_logs_target_type_target_id_index',
        ],
        'ritasi_transactions' => [
            'ritasi_transactions_period_id_user_id_index',
        ],
        'ritasi_sources' => [
            'ritasi_sources_transaction_id_user_id_index',
        ],
    ];

    public function test_migration_adds_read_and_ownership_indexes_without_adding_foreign_keys(): void
    {
        $migrationPaths = glob(database_path('migrations/*add_read_and_ownership_indexes.php')) ?: [];

        $this->assertNotEmpty($migrationPaths, 'Migrasi index tambahan harus tersedia.');

        // Database segar sudah punya sebagian index ini; hapus untuk meniru drift database live.
        foreach (self::EXPECTED_INDEXES as $tableName => $indexNames) {
            foreach ($indexNames as $indexName) {
                if (Schema::hasIndex($tableName, $indexName)) {
                    Schema::table($tableName, fn (Blueprint $table) => $table->dropIndex($indexName));
                }
            }
        }

        if (Schema::hasForeignKey('audit_logs', ['actor_user_id'])) {
            Schema::table('audit_logs', fn (Blueprint $table) => $table->dropForeign(['actor_user_id']));
        }

        $migration = require $migrationPaths[0];
        $migration->up();

        foreach (self::EXPECTED_INDEXES as $tableName => $indexNames) {
            foreach ($indexNames as $indexName) {
                $this->assertTrue(
                    Schema::hasIndex($tableName, $indexName),
                    "Index {$indexName} harus dibuat pada tabel {$tableName}."
                );
            }
        }

        $this->assertTrue(Schema::hasIndex('periods', ['id'], 'primary'), 'Primary key periods.id harus tetap ada.');
        $this->assertFalse(Schema::hasForeignKey('audit_logs', ['actor_user_id']), 'Migrasi tidak boleh menambah FK actor_user_id.');
    }

    public function test_rollback_keeps_indexes_owned_by_create_migration(): void
    {
        $migrationPaths = glob(database_path('migrations/*add_read_and_ownership_indexes.php')) ?: [];
        $migration = require $migrationPaths[0];
        $migration->up();
        $migration->down();

        foreach (self::EXPECTED_INDEXES['audit_logs'] as $indexName) {
            $this->assertTrue(
                Schema::hasIndex('audit_logs', $indexName),
                "Index {$indexName} harus tetap ada setelah rollback."
            );
        }

        $this->assertFalse(Schema::hasIndex('ritasi_transactions', 'ritasi_transactions_period_id_user_id_index'));
        $this->assertFalse(Schema::hasIndex('ritasi_sources', 'ritasi_sources_transaction_id_user_id_index'));
    }
}
