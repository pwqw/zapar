<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('consent_acceptances')) {
            return;
        }

        Schema::create('consent_acceptances', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id');
            $table->string('document', 16);
            $table->string('version', 64)->nullable();
            $table->string('fingerprint', 64);
            $table->string('source', 32);
            $table->timestamp('accepted_at');

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->index(['user_id', 'document']);
            $table->index('fingerprint');
            $table->index('accepted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_acceptances');
    }
};
