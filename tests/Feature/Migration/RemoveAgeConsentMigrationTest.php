<?php

namespace Tests\Feature\Migration;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class RemoveAgeConsentMigrationTest extends TestCase
{
    #[Test]
    public function itRemovesRetiredAgeAcceptancesAndTheAgeTextSetting(): void
    {
        $user = create_user();

        foreach (['AGE', 'TERMS', 'PRIVACY'] as $document) {
            DB::table('consent_acceptances')->insert([
                'user_id' => $user->id,
                'document' => $document,
                'version' => '1.0',
                'fingerprint' => 'fingerprint',
                'source' => 'update',
                'accepted_at' => now(),
            ]);
        }

        Setting::set('legal_age_text', 'Age text');

        $migration = require app_path('Features/Auth/database/migrations/2026_12_01_000000_remove_age_consent.php');
        $migration->up();

        self::assertSame(
            ['PRIVACY', 'TERMS'],
            DB::table('consent_acceptances')->orderBy('document')->pluck('document')->all(),
        );
        self::assertNull(Setting::get('legal_age_text'));
    }
}
