import assert from 'node:assert/strict'
import test from 'node:test'
import { extractMethodBody, findRiskyOperationsInUp } from './migration-risk-guard.mjs'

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
