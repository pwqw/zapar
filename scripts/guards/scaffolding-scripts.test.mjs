import assert from 'node:assert/strict';
import { execFileSync, spawnSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import test from 'node:test';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..');

test('docker-entrypoint.sh passes sh -n', () => {
  const result = spawnSync('sh', ['-n', resolve(ROOT, 'docker-entrypoint.sh')], {
    encoding: 'utf8',
  });
  assert.equal(result.status, 0, result.stderr);
});

test('docker-entrypoint.sh puts node_modules/.bin on PATH', () => {
  const content = readFileSync(resolve(ROOT, 'docker-entrypoint.sh'), 'utf8');
  assert.match(content, /export PATH=.*node_modules\/\.bin/);
});

test('make -n data does not use an unnamespaced --class=', () => {
  const result = spawnSync('make', ['-n', 'data'], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  assert.doesNotMatch(result.stdout, /--class=\w/);
});

test('make -n data delegates to dev:setup and imports the search index', () => {
  const result = spawnSync('make', ['-n', 'data'], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  assert.match(result.stdout, /dev:setup/);
  assert.match(result.stdout, /koel:search:import/);
});

test('make -n data runs in a one-off container bound to the calling worktree', () => {
  const result = spawnSync('make', ['-n', 'data'], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  assert.match(result.stdout, /docker run/);
  assert.doesNotMatch(result.stdout, /docker exec/);
});

test('make -n migrate runs in a one-off container bound to the calling worktree', () => {
  const result = spawnSync('make', ['-n', 'migrate'], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  assert.match(result.stdout, /docker run/);
  assert.doesNotMatch(result.stdout, /docker exec/);
});

test('make -n dev mounts a named per-worktree storage volume', () => {
  const result = spawnSync('make', ['-n', 'dev'], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  assert.match(result.stdout, /koel-web_storage-/);
});

test('make -n test-guards runs in a one-off container bound to the calling worktree', () => {
  const result = spawnSync('make', ['-n', 'test-guards'], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  assert.match(result.stdout, /docker run/);
  assert.doesNotMatch(result.stdout, /docker exec/);
});

test('make -n db starts MariaDB and creates the worktree database', () => {
  const result = spawnSync('make', ['-n', 'db'], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  assert.match(result.stdout, /docker compose up/);
  assert.match(result.stdout, /CREATE DATABASE IF NOT EXISTS/);
});

test('make -n db:legacy imports the v9.2 dump into koel_legacy', () => {
  const result = spawnSync('make', ['-n', 'db:legacy', 'LEGACY_DUMP=/tmp/x.sql'], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  assert.match(result.stdout, /koel_legacy/);
  assert.match(result.stdout, /docker exec -i koel-mariadb/);
  assert.doesNotMatch(result.stdout, /docker run/);
});

test('Makefile does not hardcode a LEGACY_DUMP path', () => {
  const content = readFileSync(resolve(ROOT, 'Makefile'), 'utf8');
  const line = content.split('\n').find((l) => l.trim().startsWith('LEGACY_DUMP'));
  assert.ok(line, 'LEGACY_DUMP line exists');
  assert.doesNotMatch(line, /\/proyectos\//);
  assert.doesNotMatch(line, /\/Users\//);
});

test('make -n db:parity runs the versioned parity SQL', () => {
  const result = spawnSync('make', ['-n', 'db:parity'], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr);
  assert.match(result.stdout, /scripts\/zapar\/legacy-parity\.sql/);
});