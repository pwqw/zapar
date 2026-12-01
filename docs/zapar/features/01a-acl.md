---
description: Zapar's ACL - five permissions, four roles, private-by-default songs and radio, inviter-scoped user management, and the publishing default the server enforces.
---

# 01a — ACL and private-by-default visibility

- **Layer:** `feat/acl` — commit 1 of 18 over `upstream/master`.
- **Depends on:** `base/zapar`, which already applies the private default and rewrites five policies.
- **Precedes:** `01f` — the publishing gate rests on `is_public` and on these policies.
- **Status:** delivered.

## What it does

Five permissions and four roles govern publishing and account management. `base/zapar` applies the
private default and rewrites `SongPolicy`, `AlbumPolicy`, `ArtistPolicy`, `PodcastPolicy` and
`UserPolicy`; `feat/acl` makes the model executable with migrations, `authorize()` before validation,
inviter-scoped listing, soft deletes and last-Admin protection. An Admin holds all five and manages
any non-anonymous account of the organization except their own; a Manager or User manages only their
invitees. Songs and radio start private; playlists, albums, artists and podcasts derive theirs from
songs, ownership, collaboration or subscription.

## How it works

1. **Settings → Users** lists non-anonymous accounts: all of them for an Admin, only those with
   `invited_by_id = auth.id` for a Manager or User. A card shows invitation state and the verified
   badge, plus the role shield.
2. A Manager or User with `manage users` invites, creates accounts at their rank or below, and edits
   name and role until acceptance.
3. An Admin edits email, password and `verified` on an active account; a prospect exposes none of
   those fields, and nobody else sees them. An accepted account is no longer editable by its inviter.
4. `DELETE api/users/{id}` soft-deletes, revokes tokens and keeps songs, playlists, podcasts and
   radio. The last Admin cannot be deleted.
5. A new song or radio is private; only a verified account sees the publish control, detailed in
   [`01f`](01f-verified-publishing.md).

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `api/users` | Lists manageable accounts | `manage` + scope by `invited_by_id` |
| `POST` | `api/users` | Creates an account | `manage`; assignable role |
| `PUT` | `api/users/{user}` | Edits name, email, password, role or `verified` | `update`; `verify` when `verified` changes; Admin for credentials |
| `DELETE` | `api/users/{user}` | Soft delete | `destroy`; same scope, rank and last Admin |
| `POST` | `api/invitations` | Invites by email | `manage`; `throttle:10,1`; cap of 20 open invitations |
| `DELETE` | `api/invitations` | Revokes an invitation of your own | `manage` + `destroy`; only the inviter or an Admin |
| `POST` | `api/invitations/accept` | Accepts the invitation | Invitation token and consent |
| `PUT` | `api/songs/publicize` | Publishes songs | `changeVisibility` per song |
| `PUT` | `api/songs/privatize` | Marks songs private | `changeVisibility` per song |
| `POST` | `api/radio/stations` | Creates a radio station | `create`; `publish` when `is_public` |
| `PUT` | `api/radio/stations/{station}` | Edits a radio station | `update`; `publish` when `is_public` changes |

## Permissions

| Piece | File:line | Effect |
|---|---|---|
| Admin gate | `app/Providers/AppServiceProvider.php:165` | `Gate::after` returns `true` for `ADMIN` when no policy resolved the ability; a policy `false` stands |
| `SongPolicy::changeVisibility` | `app/Policies/SongPolicy.php:32` | `verified` and (`MANAGE_SONGS` or ownership) |
| `RadioStationPolicy::publish` | `app/Policies/RadioStationPolicy.php:46` | `verified` only |
| `UserPolicy::update` | `app/Policies/UserPolicy.php:22` | Permission, scope, rank and, for non-Admins, the window before acceptance |
| `UserPolicy::destroy` | `app/Policies/UserPolicy.php:33` | Adds `isNotTheLastAdmin` |
| `UserPolicy::verify` | `app/Policies/UserPolicy.php:44` | `ADMIN` only |
| `UserPolicy::isWithinScope` | `app/Policies/UserPolicy.php:65` | Same organization and, for a non-Admin, own `invited_by_id` |
| `UserPolicy::isNotTheLastAdmin` | `app/Policies/UserPolicy.php:73` | Rejects deleting the only Admin |
| `UserProspectGuard::assertProspectSensitiveFieldsAreUnchanged` | `app/Services/UserProspectGuard.php:11` | A prospect changes neither email, password nor `verified` |
| `UserRepository::getManageableInOrganization` | `app/Repositories/UserRepository.php:62` | Scoped listing, anonymous accounts excluded |
| `UserStoreRequest::authorize` | `app/Http/Requests/API/UserStoreRequest.php:21` | Authorizes before validating the role |
| `UserUpdateRequest::authorize` | `app/Http/Requests/API/UserUpdateRequest.php:22` | Separates `update` from `verify` and blocks foreign credentials |
| `InviteUserRequest::authorize` | `app/Http/Requests/API/InviteUserRequest.php:16` | `manage` |
| `RevokeUserInvitationRequest::authorize` | `app/Http/Requests/API/RevokeUserInvitationRequest.php:13` | `manage` |
| `Role::canManage` | `app/Enums/Acl/Role.php:52` | Equal or lower rank |
| `Role::available` | `app/Enums/Acl/Role.php:57` | `MANAGER` and `GUEST` only with Plus |

No ACL middleware: authorization lives in the policies and in each request's `authorize()`.
`Role::default()` (`app/Enums/Acl/Role.php:27`) returns `USER`.

```text
+----------------------------------------------------------------------+
| THE INVITER SCOPE IS UNCONDITIONAL                                   |
| A Manager or a User lists only the accounts they invited; an Admin   |
| is the only role that sees the whole organization.                   |
+----------------------------------------------------------------------+
```

## Data model

| Table | Column | Type | Default |
|---|---|---|---|
| `users` | `deleted_at` | nullable timestamp | `NULL` |
| `users` | `invited_by_id` | nullable unsigned integer | `NULL` (existing column) |
| `users` | `invitation_accepted_at` | nullable timestamp | `NULL` (existing column) |
| `songs` | `is_public` | indexed boolean | `false` |
| `radio_stations` | `is_public` | boolean | `false` |

`database/migrations/2026_11_30_140000_add_soft_deletes_to_users_table.php` adds `deleted_at` and
backfills `invitation_accepted_at = created_at` on active accounts, keeping inviter access to
earlier accounts; `2026_11_30_130000_grant_management_abilities_to_user_role.php` creates the four
management permissions and grants them to `USER`. Spatie holds roles and permissions; the ACL adds none.

## UI surface

| Screen | Component | What it shows |
|---|---|---|
| Settings → Users | `resources/assets/js/components/screens/settings/UsersSettingGroup.vue` | List, active and invited filters, role-aware empty state |
| Account card | `resources/assets/js/components/user/UserCard.vue` | Role, `verified`, invitation state |
| Account menu | `resources/assets/js/components/user/UserContextMenu.vue` | Edit, revoke invitation, delete |
| Editing | `resources/assets/js/components/user/EditUserForm.vue` | Credential fields and `verified`, Admin only |
| Role picker | `resources/assets/js/components/user/RolePicker.vue` | Only roles the user may assign |
| Song visibility | `resources/assets/js/components/playable/context-menu/VisibilityItems.vue` | Publish and mark private |
| Radio forms | `resources/assets/js/components/radio/AddRadioStationForm.vue`, `EditRadioStationForm.vue` | Public checkbox only when `verified` |

## i18n

`users.*` in `resources/assets/js/locales/{en,es}.json` covers the screen with 60 keys at 60/60 parity; the
layer adds no UI key, only `app.too_many_pending_invitations` in `resources/lang/{en,es}/app.php`, at parity.

## Tests

Backend:

| File | Methods |
|---|---|
| `tests/Feature/UserManagementAbilitiesTest.php` | 2 |
| `tests/Feature/UserScopedManagementTest.php` | 10 |
| `tests/Feature/UserTest.php` | 22 |
| `tests/Feature/UserInvitationTest.php` | 15 |
| `tests/Feature/Migration/GrantManagementAbilitiesToUserRoleMigrationTest.php` | 1 |
| `tests/Unit/Policies/UserPolicyTest.php` | 7 |
| `tests/Unit/Policies/SongPolicyTest.php` | 3 |
| `tests/Unit/Policies/AlbumPolicyTest.php` | 3 |
| `tests/Unit/Policies/ArtistPolicyTest.php` | 3 |
| `tests/Unit/Policies/RadioStationPolicyTest.php` | 5 |
| `tests/Unit/Policies/PodcastPolicyTest.php` | 3 |
| `tests/Integration/Observers/UserObserverTest.php` | 5 |

Frontend:

| File | Methods |
|---|---|
| `resources/assets/js/components/screens/settings/UsersSettingGroup.spec.ts` | 6 |
| `resources/assets/js/components/user/UserCard.spec.ts` | 9 |
| `resources/assets/js/components/user/UserContextMenu.spec.ts` | 5 |
| `resources/assets/js/components/user/EditUserForm.spec.ts` | 3 |
| `resources/assets/js/components/user/RolePicker.spec.ts` | 1 |
| `resources/assets/js/components/user/InviteUserForm.spec.ts` | 3 |
| `resources/assets/js/components/user/AddUserForm.spec.ts` | 1 |

Total: 79 backend methods and 28 frontend.

## Known limits

- **The capability is not a module.** No `app/Features/Acl/`: `feat/acl` touches `app/Policies/`,
  `app/Http/Requests/API/`, `app/Repositories/UserRepository.php`, `app/Services/UserProspectGuard.php`,
  `app/Services/UserInvitationService.php`, `app/Enums/Acl/` and `database/migrations/`.
- **Only songs and radio carry `is_public`, and the server owns the default.** `S3LambdaStorage` never
  writes it; `ScansAndStoresSong` passes `shouldPublishUploads()`, `RadioService` takes the DTO's
  `is_public` (born `false`), `ScanCommand` needs `--public`, and `make_uploads_public` covers verified
  uploads (`01f`). Albums, artists, playlists and podcasts derive visibility; no album has a toggle.
- **`koel:scan --public` does not check `verified`.** The command runs without a user and publishes
  what it scans: the gap `01f` does not cover.
- **Scope rests on `invited_by_id`.** Historical accounts keep `invited_by_id = NULL`, visible only to
  an Admin; the v9.2 bridge leaves them `NULL` too.
- **`MANAGER` and `GUEST` do not exist in Community.** `Role::available()` resolves them only with
  Plus and never removes them from an installation that had them.
- **The soft delete keeps content.** The observer clears library, songs, playlists, radio and
  podcasts only on `forceDelete`.
- **The inviter keeps the delete on an accepted account.** `update` requires
  `invitation_accepted_at = NULL` for a non-Admin, `destroy` does not: the account is no longer
  editable but its inviter can still soft-delete it.
