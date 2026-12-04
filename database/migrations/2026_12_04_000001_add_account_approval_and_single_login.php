<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            $table->timestamp('approved_at')->nullable();
        });

        DB::table('users')
            ->whereNull('approved_at')
            ->update(['approved_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);

        $adminExists = DB::table('users')->where('is_admin', true)->exists();
        if (! $adminExists) {
            $admin = DB::table('users')
                ->where('email', 'admin@dlhmajalengka.go.id')
                ->first();

            $admin ??= DB::table('users')->orderBy('id')->first();

            if ($admin) {
                DB::table('users')
                    ->where('id', $admin->id)
                    ->update([
                        'is_admin' => true,
                        'approved_at' => DB::raw('COALESCE(approved_at, CURRENT_TIMESTAMP)'),
                    ]);
            }
        }

        Schema::create('active_login', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_id')->nullable();
            $table->timestamp('last_activity_at')->nullable();
        });

        DB::table('active_login')->insert([
            'id' => 1,
            'user_id' => null,
            'session_id' => null,
            'last_activity_at' => null,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('active_login');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'approved_at']);
        });
    }
};
