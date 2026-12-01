<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'deleted_at')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->softDeletes();
            });
        }

        DB::table('users')
            ->whereNull('invitation_accepted_at')
            ->whereNull('invitation_token')
            ->update(['invitation_accepted_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'deleted_at')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }
};
