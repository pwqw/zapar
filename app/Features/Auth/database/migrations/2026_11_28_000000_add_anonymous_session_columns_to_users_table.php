<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const string ACTIVITY_INDEX = 'users_anonymous_activity_index';

    public function up(): void
    {
        if (!Schema::hasColumn('users', 'is_anonymous')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->boolean('is_anonymous')->default(false);
            });
        }

        if (!Schema::hasColumn('users', 'last_activity_at')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->timestamp('last_activity_at')->nullable();
            });
        }

        if (!self::hasActivityIndex()) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->index(['is_anonymous', 'last_activity_at'], self::ACTIVITY_INDEX);
            });
        }
    }

    public function down(): void
    {
        if (self::hasActivityIndex()) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->dropIndex(self::ACTIVITY_INDEX);
            });
        }

        if (Schema::hasColumn('users', 'last_activity_at')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->dropColumn('last_activity_at');
            });
        }

        if (Schema::hasColumn('users', 'is_anonymous')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->dropColumn('is_anonymous');
            });
        }
    }

    private static function hasActivityIndex(): bool
    {
        return collect(Schema::getIndexes('users'))
            ->contains(static fn (array $index): bool => ($index['name'] ?? null) === self::ACTIVITY_INDEX);
    }
};
