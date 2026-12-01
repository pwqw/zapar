<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'avatar_source')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->string('avatar_source', 16)->nullable();
            });
        }

        DB::table('users')->whereNotNull('avatar')->whereNull('avatar_source')->update(['avatar_source' => 'manual']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'avatar_source')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->dropColumn('avatar_source');
            });
        }
    }
};
