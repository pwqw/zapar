import assert from 'node:assert/strict'
import test from 'node:test'
import {
  extractMethodBody,
  findRiskyOperationsInUp,
  isMigrationFile,
  loadAcknowledgedRiskyMigrations,
} from './migration-risk-guard.mjs'

const migrationWithNestedClosure = `<?php
return new class extends Migration {
    public function up(): void
    {
        Schema::table('songs', static function (Blueprint $table): void {
            $table->string('cover')->default('');
        });
    }

    public function down(): void
    {
        Schema::table('songs', static function (Blueprint $table): void {
            $table->dropColumn('cover');
        });
    }
};`

test('extractMethodBody ignores drops nested in down()', () => {
  const upBody = extractMethodBody(migrationWithNestedClosure, 'up')
  const downBody = extractMethodBody(migrationWithNestedClosure, 'down')

  assert.match(upBody, /string\('cover'\)/)
  assert.match(downBody, /dropColumn\('cover'\)/)
  assert.equal(findRiskyOperationsInUp(upBody).length, 0)
  assert.equal(findRiskyOperationsInUp(downBody).length, 1)
})

test('findRiskyOperationsInUp allows dropIfExists when table is recreated', () => {
  const upBody = `
        Schema::dropIfExists('user_consent_logs');
        Schema::create('user_consent_logs', function (Blueprint $table) {
            $table->id();
        });
    `

  assert.equal(findRiskyOperationsInUp(upBody).length, 0)
})

test('findRiskyOperationsInUp flags destructive drops in up()', () => {
  const upBody = `
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('verified');
        });
    `

  assert.deepEqual(findRiskyOperationsInUp(upBody), [{ risk: 'drop column' }])
})

test('isMigrationFile covers core and every feature module migrations directory', () => {
  assert.ok(isMigrationFile('database/migrations/2026_01_01_000000_create_users_table.php'))
  assert.ok(isMigrationFile('app/Features/Auth/database/migrations/2026_01_01_000000_create_roles_table.php'))
  assert.ok(isMigrationFile('app/Features/Encyclopedia/database/migrations/2026_02_02_000000_add_columns.php'))
  assert.ok(!isMigrationFile('app/Features/Auth/src/Models/User.php'))
  assert.ok(!isMigrationFile('app/Features/Auth/database/migrations/notes.txt'))
})

test('loadAcknowledgedRiskyMigrations exposes grandfathered migration paths', () => {
  const acknowledged = loadAcknowledgedRiskyMigrations()

  assert.ok(acknowledged.has('database/migrations/2026_09_27_100000_scope_settings_to_organizations.php'))
  assert.ok(!acknowledged.has('database/migrations/2099_01_01_000000_not_a_real_migration.php'))
})
