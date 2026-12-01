---
name: Zapar Migration Safety
description: Use when creating or modifying database migrations, to keep them non-destructive, idempotent, and portable across MySQL, SQLite, and PostgreSQL.
---

# Zapar Migration Safety

This skill covers the rules for creating and modifying database migrations in the zapar fork.

## Non-destructive

- Never drop columns or tables that contain data without a documented migration path.
- When modifying a column, redeclare all of its attributes (Laravel 12 drops unspecified ones).

## Idempotent

- Use `hasTable()` and `hasColumn()` guards so migrations can be re-run safely.
- Check before creating indexes or constraints.

## Portable

- No engine-specific SQL. Avoid raw `DB::statement()` with MySQL/PostgreSQL-specific syntax.
- `json`, `fullText`, and `enum` columns require engine-specific handling — use with care.
- Test against MySQL, SQLite, and PostgreSQL (CI matrix).

## down() method

- `down()` is required unless the omission is documented as accepted debt.
- `down()` must reverse the `up()` operation exactly.

## Timestamps

- Timestamps must be unique. The collision `2026_11_24_000000` is accepted and documented.
- Use sequential timestamps within a migration batch.

## Risky migrations

If the migration guard flags a migration as risky, update
`scripts/guards/baselines/acknowledged-risky-migrations.json` with justification. Never
silence the guard.

## Deploy integration

The deploy runs `migrate --pretend` and fails if any migration is pending. Ensure all
migrations are committed and tested before promoting to `main`.
