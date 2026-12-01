<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('consent_acceptances')) {
            DB::table('consent_acceptances')->where('document', 'AGE')->delete();
        }

        Setting::set('legal_age_text', null);
    }

    public function down(): void
    {
        // Deleting accepted consents and free-form age text is irreversible; this no-op is intentional.
    }
};
