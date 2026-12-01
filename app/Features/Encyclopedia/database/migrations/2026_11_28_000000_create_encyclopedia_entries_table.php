<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('encyclopedia_entries')) {
            return;
        }

        Schema::create('encyclopedia_entries', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('entity_type', 16);
            $table->string('entity_id', 26);
            $table->string('entity_name', 255);
            $table->longText('text');
            $table->string('source_url', 2048)->nullable();
            $table->string('provider', 32);
            $table->string('image_file', 1024)->nullable();
            $table->json('tracks')->nullable();
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->unique(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encyclopedia_entries');
    }
};
