---
description: Historical note on the v1 plan to move the fork from its legacy ACL to upstream's per-resource permissions - what was proposed, what shipped, and where the invariants live now.
---

# ACL migration: historical note

> **Historical.** This page records the v1 plan that replaced the legacy ACL with upstream's per-resource
> permissions. It is done; nothing below is procedure; [ADR 1](decisions.md#adr-1--acl-aligned-with-upstream-no-custom-roles) stands.

```text
v1 plan                            now
 |
 +-- 0-1  inventory, then flags     one move, no staged bridge
 +-- 2    move UI module by module  four roles, five permissions
 +-- 3    remove endpoint, service  no acl/permissions, no client
 +--> invariants: Role::canManage(), app/Policies/*, AbilityRegistry,
                  SongPolicy::changeVisibility()
```

## What the plan proposed

The v1 fork carried a central `acl/permissions` endpoint, an ACL service, a `Permissionable`
contract and a frontend client beside its own policies; upstream had replaced that layer with
per-resource permissions. The move was staged, and any conflict with a fork feature was to go to the
user before a behavior change:

| Phase | Work |
|---|---|
| 0 | Inventory every legacy ACL use and define the resource/action matrix the UI needs |
| 1 | Add permission flags to critical resources (user, album, artist, playlist, radio) while keeping the legacy endpoint alive |
| 2 | Move UI decisions to the embedded flags, module by module, with a temporary fallback |
| 3 | Remove the central endpoint, `Permissionable`, the ACL service and the obsolete tests |

## What shipped

The migration completed without a staged bridge: no `Permissionable`, no `acl/permissions`
endpoint, no central ACL service, no frontend client. Roles and permissions are upstream's:
`ADMIN`, `MANAGER`, `USER`, `GUEST` (`app/Enums/Acl/Role.php:12-15`), five permissions
(`app/Enums/Acl/Permission.php:7-11`).

Each resource carries a `permissions` object, computed by the policy:

| Resource | Flag | Where |
|---|---|---|
| Current user | `edit`, `delete` | `app/Http/Resources/UserResource.php:77-80` |
| Album | `edit` | `app/Http/Resources/AlbumResource.php:114-116` |
| Artist | `edit` | `app/Http/Resources/ArtistResource.php:105-107` |
| Playlist | `edit`, `delete` | `app/Http/Resources/PlaylistResource.php:60-63` |
| Radio station | `edit`, `delete` | `app/Http/Resources/RadioStationResource.php:51-54` |

The front end reads the user's `abilities` and each resource's `permissions`, with no per-resource
request (`resources/assets/js/composables/usePolicies.ts:13-47`). The v9.2 bridge maps `moderator`
and `artist` both to `manager` (`app/Services/Upgrade/LegacyV92Profile.php:34-40`): a data rule,
not a role the application knows.

## Where the invariants live now

| Invariant | Where |
|---|---|
| Four roles, five permissions, no custom role | ADR 1; `app/Enums/Acl/Role.php`, `app/Enums/Acl/Permission.php` |
| Anti-escalation: a role manages roles at or below its level | `Role::canManage()`, `Role::level()` |
| Per-resource flags come from the policy, not from the UI | `app/Policies/*` and the API resources above |
| A module adds an ability without editing a central policy | `App\Features\Support\AbilityRegistry` (`Gate::before`) |
| Publishing requires `verified` | `SongPolicy::changeVisibility()` (`app/Policies/SongPolicy.php:32-35`) |
| Account scope and last-Admin protection | `UserPolicy::update()`/`destroy()` and `isNotTheLastAdmin()` |
| Account and consent rules | [ADR 12](decisions.md#adr-12--account-management-is-scoped-by-invitation-not-by-organization), `docs/zapar/features/01a-acl.md`, `docs/zapar/features/01b-consent.md` |

## What did not survive

- The `acl/permissions/{type}/{id}/{action}` route, its frontend client and the staged bridge are gone: resource flags replaced the endpoint in one move.
- `MODERATOR` and `ARTIST` exist only as v9.2 source data, which the bridge maps.
