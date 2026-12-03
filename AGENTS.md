<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to enhance the user's satisfaction building Laravel applications.

## Foundational Context
This is a Laravel application. Read `composer.json` and `package.json` for the exact package versions in use, and abide by them.

## Conventions
- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts
- Do not create verification scripts or tinker when tests cover that functionality and prove it works. Unit and feature tests are more important.

## Application Structure & Architecture
- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling
- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `pnpm run build`, `pnpm run dev`, or `composer run dev`. Ask them.

## Replies
- Be concise in your explanations - focus on what's important rather than explaining obvious details.

## Documentation Files
- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

## Laravel Boost
- Laravel Boost is an MCP server that comes with powerful tools designed specifically for this application. Use them.

## Artisan
- Use the `list-artisan-commands` tool when you need to call an Artisan command to double-check the available parameters.

## URLs
- Whenever you share a project URL with the user, you should use the `get-absolute-url` tool to ensure you're using the correct scheme, domain/IP, and port.

## Tinker / Debugging
- You should use the `tinker` tool when you need to execute PHP to debug code or query Eloquent models directly.
- Use the `database-query` tool when you only need to read from the database.

## Reading Browser Logs With the `browser-logs` Tool
- You can read browser logs, errors, and exceptions using the `browser-logs` tool from Boost.
- Only recent browser logs will be useful - ignore old logs.

## Searching Documentation (Critically Important)
- Boost comes with a powerful `search-docs` tool you should use before any other approaches when dealing with Laravel or Laravel ecosystem packages. This tool automatically passes a list of installed packages and their versions to the remote Boost API, so it returns only version-specific documentation for the user's circumstance. You should pass an array of packages to filter on if you know you need docs for particular packages.
- The `search-docs` tool is perfect for all Laravel-related packages, including Laravel, Inertia, Livewire, Filament, Tailwind, Pest, Nova, Nightwatch, etc.
- You must use this tool to search for Laravel ecosystem documentation before falling back to other approaches.
- Search the documentation before making code changes to ensure we are taking the correct approach.
- Use multiple, broad, simple, topic-based queries to start. For example: `['rate limiting', 'routing rate limiting', 'routing']`.
- Do not add package names to queries; package information is already shared. For example, use `test resource table`, not `filament 4 test resource table`.

### Available Search Syntax
- You can and should pass multiple queries at once. The most relevant results will be returned first.

1. Simple Word Searches with auto-stemming - query=authentication - finds 'authenticate' and 'auth'.
2. Multiple Words (AND Logic) - query=rate limit - finds knowledge containing both "rate" AND "limit".
3. Quoted Phrases (Exact Position) - query="infinite scroll" - words must be adjacent and in that order.
4. Mixed Queries - query=middleware "rate limit" - "middleware" AND exact phrase "rate limit".
5. Multiple Queries - queries=["authentication", "middleware"] - ANY of these terms.

=== php rules ===

## PHP

- Always use curly braces for control structures, even if it has one line.

### Constructors
- Use PHP 8 constructor property promotion in `__construct()`.
    - <code-snippet>public function __construct(public GitHub $github) { }</code-snippet>
- Do not allow empty `__construct()` methods with zero parameters unless the constructor is private.

### Type Declarations
- Always use explicit return type declarations for methods and functions.
- Use appropriate PHP type hints for method parameters.

<code-snippet name="Explicit Return Types and Method Params" lang="php">
protected function isAccessible(User $user, ?string $path = null): bool
{
    ...
}
</code-snippet>

## Comments
- Prefer PHPDoc blocks over inline comments. Never use comments within the code itself unless there is something very complex going on.

## PHPDoc Blocks
- Add useful array shape type definitions for arrays when appropriate.

## Enums
- Typically, keys in an Enum should be TitleCase. For example: `FavoritePerson`, `BestLake`, `Monthly`.

=== tests rules ===

## Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== laravel/core rules ===

## Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using the `list-artisan-commands` tool.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Database
- Always use proper Eloquent relationship methods with return type hints. Prefer relationship methods over raw queries or manual joins.
- Use Eloquent models and relationships before suggesting raw database queries.
- Avoid `DB::`; prefer `Model::query()`. Generate code that leverages Laravel's ORM capabilities rather than bypassing them.
- Generate code that prevents N+1 query problems by using eager loading.
- Use Laravel's query builder for very complex database operations.

### Model Creation
- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `list-artisan-commands` to check the available options to `php artisan make:model`.

### APIs & Eloquent Resources
- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

### Controllers & Validation
- Always create Form Request classes for validation rather than inline validation in controllers. Include both validation rules and custom error messages.
- Check sibling Form Requests to see if the application uses array or string based validation rules.

### Queues
- Use queued jobs for time-consuming operations with the `ShouldQueue` interface.

### Authentication & Authorization
- Use Laravel's built-in authentication and authorization features (gates, policies, Sanctum, etc.).

### URL Generation
- When generating links to other pages, prefer named routes and the `route()` function.

### Configuration
- Use environment variables only in configuration files - never use the `env()` function directly outside of config files. Always use `config('app.name')`, not `env('APP_NAME')`.

### Testing
- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

### Vite Error
- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `pnpm run build` or ask the user to run `pnpm run dev` or `composer run dev`.

=== laravel/v12 rules ===

## Laravel 12

- Use the `search-docs` tool to get version-specific documentation.
- Since Laravel 11, Laravel has a new streamlined file structure which this project uses.

### Laravel 12 Structure
- In Laravel 12, middleware are no longer registered in `app/Http/Kernel.php`.
- Middleware are configured declaratively in `bootstrap/app.php` using `Application::configure()->withMiddleware()`.
- `bootstrap/app.php` is the file to register middleware, exceptions, and routing files.
- `bootstrap/providers.php` contains application specific service providers.
- The `app\Console\Kernel.php` file no longer exists; use `bootstrap/app.php` or `routes/console.php` for console configuration.
- Console commands in `app/Console/Commands/` are automatically available and do not require manual registration.

### Database
- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.
- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models
- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== phpunit/core rules ===

## PHPUnit

- This application uses PHPUnit for testing. All tests must be written as PHPUnit classes. Use `php artisan make:test --phpunit {name}` to create a new test.
- If you see a test using "Pest", convert it to PHPUnit.
- Every time a test has been updated, run that singular test.
- When the tests relating to your feature are passing, ask the user if they would like to also run the entire test suite to make sure everything is still passing.
- Tests should test all of the happy paths, failure paths, and weird paths.
- You must not remove any tests or test files from the tests directory without approval. These are not temporary or helper files; these are core to the application.

### Running Tests
- Run the minimal number of tests, using an appropriate filter, before finalizing.
- To run all tests: `php artisan test --compact`.
- To run all tests in a file: `php artisan test --compact tests/Feature/ExampleTest.php`.
- To filter on a particular test name: `php artisan test --compact --filter=testName` (recommended after making a change to a related file).

=== tailwindcss/core rules ===

## Tailwind CSS

- Use Tailwind CSS classes to style HTML; check and use existing Tailwind conventions within the project before writing your own.
- Offer to extract repeated patterns into components that match the project's conventions (i.e. Blade, JSX, Vue, etc.).
- Think through class placement, order, priority, and defaults. Remove redundant classes, add classes to parent or child carefully to limit repetition, and group elements logically.
- You can use the `search-docs` tool to get exact examples from the official documentation when needed.

### Spacing
- When listing items, use gap utilities for spacing; don't use margins.

<code-snippet name="Valid Flex Gap Spacing Example" lang="html">
    <div class="flex gap-8">
        <div>Superior</div>
        <div>Michigan</div>
        <div>Erie</div>
    </div>
</code-snippet>

### Dark Mode
- If existing pages and components support dark mode, new pages and components must support dark mode in a similar way, typically using `dark:`.

=== tailwindcss/v4 rules ===

## Tailwind CSS 4

- Always use Tailwind CSS v4; do not use the deprecated utilities.
- `corePlugins` is not supported in Tailwind v4.
- In Tailwind v4, configuration is CSS-first using the `@theme` directive — no separate `tailwind.config.js` file is needed.

<code-snippet name="Extending Theme in CSS" lang="css">
@theme {
  --color-brand: oklch(0.72 0.11 178);
}
</code-snippet>

- In Tailwind v4, you import Tailwind using a regular CSS `@import` statement, not using the `@tailwind` directives used in v3:

<code-snippet name="Tailwind v4 Import Tailwind Diff" lang="diff">
   - @tailwind base;
   - @tailwind components;
   - @tailwind utilities;
   + @import "tailwindcss";
</code-snippet>

### Replaced Utilities
- Tailwind v4 removed deprecated utilities. Do not use the deprecated option; use the replacement.
- Opacity values are still numeric.

| Deprecated |	Replacement |
|------------+--------------|
| bg-opacity-* | bg-black/* |
| text-opacity-* | text-black/* |
| border-opacity-* | border-black/* |
| divide-opacity-* | divide-black/* |
| ring-opacity-* | ring-black/* |
| placeholder-opacity-* | placeholder-black/* |
| flex-shrink-* | shrink-* |
| flex-grow-* | grow-* |
| overflow-ellipsis | text-ellipsis |
| decoration-slice | box-decoration-slice |
| decoration-clone | box-decoration-clone |
</laravel-boost-guidelines>

## Architecture
- Koel loads data progressively — there is no method to fetch all songs at once. Songs are loaded lazily per screen/context. This is by design for large libraries. Never assume the playable store vault contains all songs.

## Code Organization
- **Read an existing method or attribute before reusing it.** Open its definition first. Never call anything marked `@deprecated` from new code — use what it wraps instead (e.g. `$album->artist->is_various`, not the deprecated `$album->is_compilation`).
- Traits must be placed in a `Concerns` subfolder (namespace) relative to their consumers (e.g. `App\Ai\Tools\Concerns\PlaysMusic`).
- Interfaces must be placed in a `Contracts` subfolder (namespace) relative to their consumers (e.g. `App\Ai\Tools\Contracts\SomeInterface`).

## Spelling
- Use US English spelling for all identifiers (PHP method/class/property names, TS/Vue variables and components), comments, docstrings, doc pages, and user-visible strings: `serialize` / `serializer` (not `serialise`), `color` (not `colour`), `initialize` (not `initialise`), `behavior` (not `behaviour`), `organize` / `organization`, `favorite`, `analyze`. Koel's codebase — and PHP's SPL (`JsonSerializable`) — is uniformly American; don't drift British by reflex.

## Self-Explanatory Code
- Code should read on its own. If a piece of code needs a comment to be understood, that's a signal the code is wrong, not that the comment is needed — refactor it: extract a named helper, rename a variable to encode intent, lift a condition into a named flag, pull a block into a small function. Use a comment only when refactoring genuinely can't carry the intent (a hidden invariant, a workaround tied to a specific external bug, behaviour a reader would otherwise misjudge). Never write comments that narrate the next line, summarise the surrounding block, or restate what well-named identifiers already say.
- **The "hidden invariant" carve-out is not a license — it is a last resort.** If you catch yourself writing a comment to explain that two things are different, that an order matters, or that a value means something specific, the fix is a better identifier, not a sentence. `$recordingMbid = Arr::get($track, 'recording.id')` already says the link targets the recording; a line above it explaining that a release track and a recording are distinct entities is noise. Encode the distinction in the name, then delete the comment.
- **Never write comments in tests.** A test's method name plus its assertions are the documentation. A comment above an assertion restating what the assertion checks is always noise — rename the test instead.
- **A method name says what it acts on.** Never end a name on a bare preposition that stands in for the object — `registerFor()`, `resolveFor()`, `getFor()`, `handleWith()` make the reader ask "for what? for whom?". Name the thing: `registerOrganizationProvider($organization, …)`, not `registerFor($organization, …)`. A preposition is fine once the object is named (`resolveHomeUrlForUser()`), because the name already says what is resolved. Applies to PHP and TS/JS alike.
- Don't use single-letter variable names. The only allowed ones are `i` / `j` for loop counters, `h` for the test harness, and `$e` for the exception variable in `catch (Throwable|Exception|Error $e)` blocks (PHP's universal idiom — analogous to `e` for events in JS/TS event handlers). For everything else (callback params, destructured fields, lambda args, etc.) pick a name that says what it is.
- Never combine assignment with return. Always `$x = expr;` then `return $x;` on a separate line — `return $x = expr;` cramming two effects into one statement is forbidden in PHP, TS, and JS.

## Code Formatting — Breathing Room
- Put a blank line between distinct logical phases. Don't cram declarations, conditionals, and returns into one wall of code. Applies in three places:
    1. **Inside a function**, between phases: declarations → guard clauses → setup → main work → return. Each phase is its own paragraph.
    2. **After early-return guard clauses**, before the next phase resumes. `if (!el) return;` is a phase boundary, not a line of setup.
    3. **At the top level of a module/`<script setup>` block**, between adjacent composable / lifecycle-hook / standalone-watcher calls. `onMounted(...)`, `onBeforeUnmount(...)`, `watch(...)` are independent registrations — separate them.
- Don't manufacture blank lines mid-block — only at real phase boundaries. The test: removing the blank would jam two different *intents* together, not two related lines of the same intent.

## PHP Conventions
- **Enum cases are UPPER_SNAKE_CASE** (`PlayableType::SONG`, `ListeningPeriod::ALL_TIME`), like every enum in `app/Enums`. This overrides the generic Laravel guideline above that suggests TitleCase keys.
- Always prefer Laravel's built-in helpers over custom implementations (e.g. `str()->plural()`, `Str::slug()`, `Arr::flatten()`, etc.). Do not reimplement what Laravel already provides.
- For guard clauses that throw on a condition, always reach for `throw_if($condition, ExceptionClass::class, ...$args)` / `throw_unless($condition, ExceptionClass::class, ...$args)` before writing `if (…) { throw new …; }`. The Laravel helpers read as a single declarative line, and the extra args are forwarded to the exception constructor. Plain `if`/`throw` is only correct when the throw branch has to do additional work (logging, side effects) before throwing.
- All methods must have explicit visibility (`public`, `protected`, or `private`). Never omit the visibility keyword, even on interface methods or static methods.
- Methods that don't reference `$this` must be declared `static`. The one exception is a public method on an injectable (DI) service, which stays an instance method for testability and decoupling; private and protected methods are static there too.
- Always use the least visibility possible. Use `private` by default; only use `protected` or `public` when required by inheritance or external access.
- Never use `empty()` to check arrays. If the variable is known to be an array, use `!$array` instead. Don't compare to `[]` either.
- When a string contains quotes, don't use escaped double quotes (e.g. `"Playlist \"$name\" created"`). Use `sprintf()` with a single-quoted format string instead (e.g. `sprintf('Playlist "%s" created', $name)`).
- Never query models directly (e.g. `Model::query()->where(...)`) outside of the corresponding Repository class. All model lookups and queries must go through the appropriate Repository (e.g. `PlaylistRepository`, `SongRepository`).
- Repositories are read-only — they must never create, update, or delete records. Write operations belong in services or on the models directly.
- **A repository read that returns a `LazyCollection` is named `lazyGet*`** — the laziness goes in front of the verb, never instead of it and never as a suffix: `lazyGetWithoutMbid()`, not `lazyWithoutMbid()` (no verb) and not `getWithoutMbidLazily()` (buried). A bare `get*` promises a hydrated `Collection`, so a caller has to be told at the call site which one it is getting. Pair it with a separate `count*` method when a total is needed, since counting a lazy read would consume it.
- **Always use dependency injection when it is possible. Reaching for `app()` / `resolve()` to pull a class out of the container is a code smell** — the only routine exception is integration tests. Laravel builds controllers, commands, jobs, listeners, middleware, rules, observers registered via `#[ObservedBy]`, and anything else it resolves itself, so those take their collaborators as constructor parameters. Container resolution is acceptable only where constructor injection genuinely cannot reach: a factory that also takes runtime arguments, a static context, or an object the framework instantiates without the container. When you think you have such a case, say so explicitly rather than reaching for `app()` quietly.
- **A controller gets the current user by injection: `private readonly Authenticatable $user` in the constructor, with `/** @param User $user */` above it.** Never `$request->user()`, `auth()->user()` or `Auth::user()`. Check permissions on that user (`$this->user->can(...)` / `cannot(...)`), or with `$this->authorize(...)` when a 403 is the right answer — never inject `Gate` for it.
- For config values needed by services, use the `#[Config('key')]` attribute on constructor parameters (from `Illuminate\Container\Attributes\Config`) — never call `config()` inside the service.
- All closure parameters must be type-hinted. Never use untyped closure arguments (e.g. `function (Builder $query)`, not `function ($query)`).
- When parsing or manipulating URLs, use `Illuminate\Support\Uri` instead of `parse_url()`.
- **Write validation rules with Laravel's rule builders** (`Rule::required()`, `Rule::string()->max(255)`, `Rule::numeric()->integer()->min(1)`, `Rule::in([...])`, `Rule::unique(...)->ignore(...)`), never as `'required|string|max:255'` strings or bare rule names. A typo in a builder is caught by static analysis; a typo in a string only fails at runtime. Keep a string only for a rule that has no builder (e.g. `'min:1'` on an array, `'required_if:type,byYear'`).
- Do not add return type declarations to controller methods — controller responses are too dynamic/flexible for strict return types.
- Keep controllers thin. A controller method's job is: parse input → authorize → delegate → shape the response (resources/JSON). When a method starts accumulating data-loading orchestration, eager-load bookkeeping, multi-collection merges, or any multi-step domain logic, push that work into a service. Prefer extending an existing service in the same domain (e.g. `MediaBrowser` for browse-side folder operations) over creating a new one. Services return raw domain objects (Collections, Models) — Resource/JSON wrapping stays in the controller. Authorization stays in the controller too, so unauthorized requests fail before expensive data loads.
- NEVER perform direct Eloquent writes from a controller — no `$model->update(...)`, `->save()`, `->create(...)`, `->delete()`, `->fill()->save()`, relationship `attach`/`detach`/`sync`, or `Model::query()->update/delete`. Every persistence operation goes through a service method (the service may write on the model directly). Controllers only read (via repositories), authorize, and delegate. Even a one-line `$model->update($changes)` belongs in a service — it's the seam where validation, events, and transactions later live. When the obvious service method is a full-update path that doesn't fit (e.g. a partial patch, or one with side effects like folder re-attachment or rule-wiping you don't want), add a focused service method (e.g. `PlaylistService::patchDetails`) rather than writing inline or misusing the heavy one.
- Value objects in `app/Values/` must use a `final readonly class` with a `private __construct(...)` and a `public static function make(...): self` factory. Call sites construct them via `Foo::make(...)`, never `new Foo(...)`. The reference shape is `App\Values\Radio\RadioStationCreateData`.

## Environment Variables Documentation
- When adding, removing, or modifying environment variables in `.env.example`, always update `docs/environment-variables.md` to stay in sync.

## Branching & Release Workflow (Linear Stack)

This repository is a fork of Koel maintained by **zapar**. `main` is not a trunk that receives merges:
it is a linear stack of 19 commits over `upstream/master`, one per layer, and the tree at its tip is
the product tree. The stack is generated from that target tree: the layers decompose it, and no
intermediate commit is patched by hand. A change enters the layer that owns it. A validated annotated
tag `zapar_vX.X.X` is the only deploy trigger, pinned by SHA; `main` runs the full suite on every
push and never deploys.

This repository uses **GitHub** as its only forge and **GitHub Actions** as its only CI. Any
reference to another forge — in code, documentation, plans, or memory — is a defect and must be
corrected. The sole exception is the GitLab SSO logo in
`resources/assets/js/components/auth/sso/OpenIDLoginButton.vue`, which is upstream OIDC
functionality and stays.

### The stack

`main` is exactly these 19 commits, in this order:

| # | Anchor | What it adds |
|---|---|---|
| 0 | `base/zapar` | Platform and scaffolding: contracts, discovery, settings, i18n, guards, environment, rewritten `User` and policies, base routes, catalogs |
| 1 | `feat/acl` | ACL and private-by-default visibility |
| 2 | `feat/consent` | Legal consent |
| 3 | `feat/anonymous-sessions` | Anonymous sessions |
| 4 | `feat/google-sso` | Google SSO |
| 5 | `feat/forced-plus` | Forced Plus |
| 6 | `feat/verified-publishing` | Verified-only publishing |
| 7 | `feat/encyclopedia` | Artist and album encyclopedia |
| 8 | `feat/streaming` | Direct radio streaming |
| 9 | `feat/welcome-message` | Configurable welcome message |
| 10 | `feat/embedded-pages` | Embedded public pages |
| 11 | `feat/branding` | Per-installation branding |
| 12 | `feat/my-songs` | Own-songs screen |
| 13 | `feat/demo-seeders` | Demo libraries |
| 14 | `feat/promo-banners` | Promo banners |
| 15 | `feat/remove-plus` | Hidden commercial surface |
| 16 | `feat/share-metadata` | Canonical, Open Graph and Twitter metadata |
| 17 | `feat/login-cover` | Login cover |
| 18 | `feat/google-mobile-sso` | Google sign-in for the Android app |

The order is the dependency order: a layer may build only on the layers below it. One layer is one
commit — an anchor never grows a second commit, because the review diff is the layer's whole delta.
And the tree at the tip of `main` must equal the target tree: a difference is a bug, not a style
choice.

### `base/zapar` is the one declared exception

`base/zapar` sits at the bottom of the stack although the i18n work and the platform seams it carries
touch files in every area: it is the single declared exception to the dependency rule. It is not
scaffolding alone and it is not executable by itself — it rewrites `app/Models/User.php`, five
policies, the base routes and the catalogs, and it stubs the modules the later layers complete. Only
the tip of the stack is a complete tree.

### Anchors

The tip of each layer is a local review anchor. Anchors are not published: `origin` receives `main`
and the release tags, nothing else.

Read a layer's delta against the layer below it:

```bash
git diff <anchor>~1..<anchor>
git diff base/zapar~1..base/zapar     # ~1 of layer 0 is upstream/master
```

Never measure a layer from `merge-base main <anchor>`: with `main` at the tip of the stack, the merge
base of an anchor is the anchor itself, and the diff is empty.

An anchor is a review handle, nothing else: nobody bases work on it, nobody merges it, and no worktree
checks one out across a sync.

### Where a change goes

1. The change enters the layer that owns it. A fix enters the layer that introduced the behavior;
   there is no fix layer and no fix branch.
2. Rewrite that layer with the whole change and replay the later layers on top, in order. The target
   tree does not change: the new tip is the old tip plus the intended change.
3. A new module is a new layer at the end of the stack, with its page and its
   `app/Features/<Module>/guard/endpoints.json` entry.
4. A layer may touch any file, central or not. Every central file it touches is declared in its page
   and recorded in `docs/zapar/layers.json` (paths and `conflictSurface`) and
   `docs/zapar/layers.upstream.json` (state and `requires`); `mapping.md` §5 is the area map, not the
   delta ledger. Overlap between layers is normal, and order decides, not exclusion. The layer's delta
   is what the reviewer reads.
5. The layer that introduced a hunk owns that hunk's conflict when the base moves. Resolve it in the
   lowest layer that can carry the change — normally the layer that introduced it — and let the later
   layers inherit the result.

### Rebuilding and syncing with upstream

`main` never absorbs `upstream/master` with a merge. The whole stack is rebased as a unit:

```bash
git fetch upstream
git switch main
git rebase --update-refs upstream/master
```

`--update-refs` moves the 19 anchors with `main`. It does not update a branch checked out in a
worktree, so no worktree may hold an anchor while the sync runs. Never merge `main` or upstream into a
layer.

After the rebase, reapply the six i18n values in the layers that own them and run the gates. Review
the replayed stack with `git range-diff upstream/master <old-main> <new-main>`: it must show the same
patches plus the intended change. `git log --oneline --first-parent upstream/master..main | wc -l`
must print 19.

### Release and deploy

- A release is an annotated tag `zapar_vX.X.X` on a commit reachable from `main`, where `X.X.X`
  equals `.version` without the leading `v`; a fix is the next `zapar_vX.X.X-Y`. Tags never move.
- `.version` is Koel's and already reads `v10.0.0`; it is not bumped by hand.
- Only a validated tag deploys, pinned by SHA; `main` runs the full suite on every push and never deploys.
- The tag workflow validates the pattern, `.version`, the annotated object, ancestry of `main` and the
  `-Y` order, then runs tests, guards, lint and build before touching the server.
- Deploy order: mandatory verified backup → `migrate --force` → `zapar:upgrade-data --from=9.2` →
  caches → smoke test. Any failure aborts the deploy.
- `integration/dev` and the `release` branch are retired: neither is a base, a PR target, a tag or a CI
  trigger. `scripts/integration.sh` stays in the tree as historical tooling; there is no preview branch
  left for it to refresh.

### Worktrees

One branch, one worktree. `main` stays in the main checkout; every other branch lives under
`<dirname(main checkout)>/worktrees/` and is resolved by name, never by assumed path:

```bash
bash scripts/worktree.sh path <branch>
bash scripts/worktree.sh ensure <branch> [base]
bash scripts/worktree.sh doctor
```

`ensure` never creates branches: create the branch from `main` first (`git branch <branch> main`).
`doctor` audits dirty trees, duplicate checkouts and a rebase or merge left in progress.

Anchors are not checked out. They are refs: read them with `git diff`/`git show`, never as a working
tree, and never leave one checked out across a sync — `--update-refs` skips a branch checked out in a
worktree, so that anchor would stay behind.

Move the session to the worktree with `tools.opencode.session.move`, then verify the branch, HEAD and
a clean tree before touching a file. `make dev` is run by the human in the worktree; the agent asks
for the exact command and directory, waits, then verifies with `docker logs koel-web-dev` and
read-only `docker exec`. The agent never runs `make dev`, `make test`, `make migrate`, `make data` or
`docker run`.

### Hard rules

- `main` is a linear stack: no merge commits, and `upstream/master` is absorbed by rebase only.
- One layer, one commit; no commit on top of an anchor.
- The tip tree must equal the target tree.
- A change enters the owning layer; no per-feature branches, no fix branches, no chore layers.
- A layer may change a central file, but its delta must be declared.
- A conflict is resolved once, in the layer that owns the hunk; the later layers inherit it.
- Anchors are local: not pushed, not merged, not a base, not checked out across a sync.
- `integration/dev` is retired, and so is `release` as a branch.
- Only a validated `zapar_vX.X.X` tag on `main` deploys; tags never move.
- Zapar never runs `php artisan koel:release` — that command belongs to upstream Koel.

### Naming

- Anchors are `base/zapar` plus one `feat/<slug>` per layer, kebab-case, named after the capability or
  module. There is no `NN` prefix.
- An occasional documentation or infrastructure branch is cut from `main` and returns by PR. It is not
  a layer, not a base, and it is not reviewed with the layer anchors.

Load `zapar-feature-branch` before starting work; load `zapar-verification` before declaring it
done. See `docs/zapar/` for operational detail.

## Local development, guards and deploy

### Make targets (from the `Makefile`)

| Target | What it does |
|---|---|
| `make help` | Lists targets from the `##` comments. |
| `make setup` | First run in a worktree: `build` + `install-deps` + `data`. |
| `make build` | Builds the `koel/web` Docker image. |
| `make env` | Normalizes `.env` for local dev (MariaDB + `APP_KEY`, database `koel_<slug>`); idempotent. |
| `make db` | Starts the single `koel-mariadb` container and creates this worktree's `koel_<slug>` database. |
| `make db:shell` | Opens a MariaDB session on this worktree's database. |
| `make db:legacy` | Imports the v9.2 dump into `koel_legacy` (drops the existing database). |
| `make db:parity` | Runs the read-only parity checks against `koel_legacy`. |
| `make db:reset` | Deletes the MariaDB volume — destructive; all local databases are lost. |
| `make db:logs` | Follows the MariaDB container logs. |
| `make dev` / `make up` | Runs `koel-web-dev` on port 8000 with code mounted, named volumes and `--network koel`. |
| `make install-deps` | Installs Composer and Node dependencies into the Docker volumes. |
| `make test` | `test-front` then `test-backend`. |
| `make test-front` | `pnpm run test` in the container. |
| `make test-backend` | `php artisan test --compact` with SQLite in memory. |
| `make test-guards` | The guard and CI-script suites (`node --test scripts/guards/*.test.mjs scripts/ci/*.test.mjs`) in a container. |
| `make migrate` | `artisan migrate --force` in a one-off container bound to this worktree, on the `koel` network. |
| `make data` | Recreates the DB, seeds the admin (`admin@koel.dev` / `KoelIsCool`), runs `dev:setup` for the demo data when the seeders layer is present, then imports the search index. |
| `make stop` / `make down` | Stop containers, including MariaDB; the volume is preserved. |
| `make clean` | Remove containers, image and this worktree's storage volume; the MariaDB volume is preserved. |
| `make logs` / `make shell` | Follow logs or open a shell. |
| `make hot-rm` | Removes `public/hot`. |

### Dev environment per worktree

- Each worktree keeps its own `.env` (normalized by `make env`: MariaDB + `APP_KEY`) and its own database (`koel_<slug>`) in the single `koel-mariadb` container.
- Code is bind-mounted; `node_modules`, the pnpm store and `storage` live in named Docker volumes shared across dev/test/shell, so dependencies install once.
- Storage is per worktree (`koel-web_storage-<slug>`), keeping the TNT search index, cache and logs stable across restarts and isolated between worktrees.
- `make dev` starts PHP, `vp build --watch` and the service-worker watch under `concurrently`; assets rebuild on edit, served from `public/build`.
- `make migrate` and `make data` run in a one-off container on the `koel` network and do not need `make dev`; they never touch another worktree's database.
- `make stop` and `make clean` do not delete the MariaDB volume; only `make db:reset` does.

### Guards

| Guard | What it protects |
|---|---|
| `feature-purity-guard.mjs` | The legacy numbered v2 branches still in `refs/heads` (except the `01a`–`01e` capability branches): they touch no central file and carry no merge, measured from their `merge-base`. It is not a layer metric and does not audit the stack; a layer is reviewed with `<anchor>~1..<anchor>`. |
| `routes-baseline-guard.mjs` | The fork's route surface (`routes/api.base.php` + `app/Features/*/routes/*.php`). A missing route fails unless `JUSTIFIED_ROUTE_REMOVAL=1`. |
| `endpoints-contract.mjs` | Every frontend call resolves to a backend route and every declared endpoint exists. |
| `migration-risk-guard.mjs` | Flags `dropColumn`, `Schema::rename`, `renameColumn`, `->change` and dropped tables in the `up()` of new migrations. |
| `agentic-docs-guard.mjs` | Agent docs, frontmatter and the `docs/zapar/` references in this file stay valid. |
| `layer-manifest-guard.mjs` | The generated `docs/zapar/layers.json` matches a regeneration from the 19 commits, every touched seam is declared in `requires`, and `ready` implies an empty `requires`. Not in `guard:all`: it needs the 19 commits and `upstream/master`, which a shallow PR checkout does not have; run it after each rebuild. |

### Deploy (commands run in `REPO_PATH`)

```bash
composer install --no-dev --optimize-autoloader --no-interaction
php artisan zapar:upgrade-data --from=9.2 --preflight
php artisan zapar:backup-database
php artisan migrate:status --no-interaction
php artisan migrate --force --pretend --no-interaction
php artisan migrate --force --no-interaction
php artisan migrate:status --no-interaction
php artisan zapar:upgrade-data --from=9.2 --profile=production --report=storage/app/zapar-upgrade.json
mkdir -p storage/app/public/images
if [ ! -e public/storage ] && [ ! -L public/storage ]; then php artisan storage:link --relative; fi
if [ ! -d public/storage/images ]; then echo 'public/storage/images is not reachable'; exit 1; fi
php artisan config:clear
php artisan zapar:upgrade-legacy-artwork
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
php artisan zapar:smoke-test
```

`main` runs the full suite on every push and deploys nothing. A validated annotated tag
`zapar_vX.X.X` (or `zapar_vX.X.X-Y`) triggers `Deploy Tag`: validation, the full suite, a build of the
tagged SHA, then on the host the bridge preflight, `zapar:backup-database` (a verified dump under
`storage/app/backups/`), migrations, `zapar:upgrade-data --from=9.2 --profile=production`, the
non-destructive legacy-artwork copy, caches and `zapar:smoke-test`. The deploy aborts if the preflight,
backup, migration, data bridge, artwork backup or copy, suite or smoke test fails. Full inventory,
variables and rollback are in `docs/zapar/deploy.md`.

### Known limits and gaps

- Podcasts and episodes have no visibility column: they are public by design because their RSS needs public audio. The private-by-default rule covers songs and radio stations.
- Share metadata is full only for songs, albums, artists and documents; playlists, podcasts and episodes get generic metadata with `noindex`.
- Clean URLs (`CLEAN_URLS_ENABLED=true`) are required for server-side share metadata and for `/embed/*` frame-ancestors handling.
- The stack runs no backfill: visibility and verification come from the column defaults, so pre-existing content keeps whatever the schema defines (`docs/zapar/decisions.md`, ADR 3).
- `FORCE_PLUS_LICENSE` changes no stored data; it only makes license checks resolve as Plus.

## Zapar documentation

The fork's own documentation lives in `docs/zapar/`. Read the relevant file before changing a layer
or cutting a release:

- `README.md` — index of the 20 layer pages and the product overview.
- `workflow.md` — the stack in operational detail: review, rebuild, sync, release and rollback.
- `feature-modules.md` — the module contract: layout, seams, central files and the declared delta.
- `mapping.md` — which layer owns which module, file and central, and where upstream conflicts fall.
- `v2-refactor.md` — historical record of the module refactor; the two-level base it introduced was
  replaced by the stack.
- `features/00-scaffolding.md` and `features/01-platform.md` — the two halves of layer 0. Every other
  layer has its page in `features/`.
- `deploy.md` — the production deploy contract (secrets, steps, failure modes).
- `testing.md` — how the gates are run, including the backend matrix, the five guards and the guard
  tests.
- `upstream-sync.md` — how to rebase the stack on a new `upstream/master` and reapply the i18n values.
- `decisions.md` — accepted architectural decisions and their consequences.
- `acl-upstream-merge-strategy.md` — historical note on the v1 ACL migration plan and where the
  invariants live now.

When a change makes one of these files wrong, fix it in the same layer; these documents live in
`base/zapar`.

## Git Commits
- Use [Conventional Commits](https://www.conventionalcommits.org/) for all commit messages (e.g. `fix:`, `feat:`, `chore:`, `test:`, `refactor:`, `docs:`, `ci:`, etc.).
- Focus on the feature/purpose, not implementation details. For example, prefer "feat: show current playing song during radio stream" over "feat: radio station ICY metadata now-playing". Same applies to PR titles.
- Never attribute work to AI in any artifact: no "Generated with Claude Code", "Assisted by AI", "Co-Authored-By: Claude/ChatGPT/Copilot/AI" lines, no AI-tool mentions in commits, PR titles, PR descriptions, issue comments, code comments, or doc pages. The author is the human running the tool.
- When the implementation of a PR changes (e.g. during code review), always update the PR title and description to reflect the current state of the changes.
- **Keep PR descriptions short.** Say what the PR is for and, where it is not obvious, why. A few sentences is usually the whole description. Do not add a `Testing` section, a `Scope` section, or a section listing what was deliberately left out — reviewers read the diff for that, and the tests are in it. No walking through the implementation, no restating what the code shows, no recording of alternatives considered or verification performed. If a detail only matters to whoever wrote the branch, leave it out.
- **Fold `AGENTS.md` changes into the PR that prompted them.** When a review finding or a "make it a rule" instruction lands mid-PR, commit the `AGENTS.md` (or scoped `*/AGENTS.md`) edit into that same PR — don't leave it uncommitted, and don't save it for a separate branch. The rule and the code that motivated it are one reviewable unit: the diff is the evidence for why the rule exists. This extends to any unrelated in-progress `AGENTS.md` work already sitting in the tree — fold it in rather than splitting hairs over relatedness.

## Releasing (upstream Koel)

- This section applies to upstream Koel releases only. Zapar releases follow
  § Branching & Release Workflow and never run `php artisan koel:release`.

- To release a new version, run `php artisan koel:release` (interactive) or `php artisan koel:release {patch|minor|major|vX.Y.Z}`. The command handles the version bump, commit, tag, `latest` tag move, and the sync of upstream Koel's own `release` branch.
- Do not bump `.version`, create release tags, or move the `latest` tag manually — always use `php artisan koel:release`.
- After the command finishes, the draft release is **not** immediately available on https://github.com/koel/koel/releases. The tag push triggers the `Upload Release Assets` GitHub Action (`.github/workflows/release.yml`), which sets up PHP/Node, builds assets, packages the zip/tarball, and only then creates the draft release. This typically takes several minutes.
- Wait for the workflow to finish before opening the releases page. Poll with `gh run list --workflow=release.yml --limit 1` or block on it with `gh run watch` (pick the most recent run). Once it's `completed/success`, the draft release exists and can be edited/published on GitHub.
- For minor/patch releases, you may be asked to write the release notes. Follow the convention of prior releases (e.g. v9.1.1, v9.1.0, v8.3.1):
    - Title: `vX.Y.Z` (no codename — codenames are reserved for major versions like "Beethoven" in v9.0.0, "Tchaikovsky" in v8.0.0).
    - Body matches GitHub's auto-generated format. Easiest way: `gh api repos/koel/koel/releases/generate-notes -F tag_name=vX.Y.Z -F previous_tag_name=vPREV --jq .body` to fetch the auto-generated body, then apply it with `gh release edit vX.Y.Z --repo koel/koel --notes-file -`.
    - Required structure: a `## What's Changed` section with bullets in the form `* <full conventional-commit subject> by @<author> in <PR or commit URL>`, optionally a `## New Contributors` section, and a trailing `**Full Changelog**: https://github.com/koel/koel/compare/vPREV...vX.Y.Z` line.
    - Do not rewrite or summarize commit subjects — keep them verbatim. Direct-to-master commits without PRs link to the commit SHA URL instead of a PR URL.
    - **Publish (un-draft) the release before tagging koel/franken or koel/docker.** Both downstream build scripts `curl https://github.com/koel/koel/releases/download/vX.Y.Z/koel-vX.Y.Z.tar.gz`, and that URL returns 404 for draft releases — the build fails. Apply notes and publish in one shot: `gh release edit vX.Y.Z --repo koel/koel --notes-file /tmp/notes.md --draft=false`. Only leave it as a draft if you're releasing koel/koel in isolation (no franken/docker companion).
- If a downstream build fails because koel/koel was still a draft at the time, recover with `gh workflow run release.yml --repo koel/franken -f koel_version=vX.Y.Z` for franken. koel/docker has no such input — koel/docker#226 removed `workflow_dispatch` so a tag push is the only way to release — so recover there with `gh run rerun <failed-run-id> --repo koel/docker`, which replays the build against the tag that already exists.

## AI Assistant Tools
- When AI assistant tool capabilities change (added, removed, or updated), always update the sample prompts in `AiSamplePrompts.vue` to reflect the current abilities.

## Testing Assertions
- When asserting two Eloquent models are the same, use `assertTrue($modelA->is($modelB))` instead of comparing IDs.
- Never resort to `ReflectionClass` / `ReflectionProperty` / `ReflectionMethod` in tests to peek at private state, instantiate classes with private constructors, or invoke private methods. If a test "needs" reflection, the smell is the test or the code: the production class should expose what's necessary via a public factory, the dependency should be injectable, or the test should construct the dependency itself (TOTP and similar deterministic primitives need no shared instance). Refactor instead of reaching for reflection.

## Test Scope
- Write only the tests a change needs. Each test must be able to catch a regression no other test catches: one per branch or call site of ours, not one per way of reaching it.
- Never test the framework. Declarative config (attributes, casts, `$with`, route and middleware registration, validation rule names) gets no test of its own unless our code computes it.
- Never repeat coverage. If a unit test already asserts a call or a branch, don't add a feature test that proves the same thing through HTTP, and vice versa. Before adding a test, check what existing tests already cover.

## Model Factories
- Use `createOne()` to create a single model and `createMany()` to create a collection. Never use `create()` directly, as its return type is ambiguous (single model or collection depending on arguments).
- Wire parent relationships with `->for($parent)` instead of passing foreign keys in the attributes array. For polymorphic relations, pass the relation name as the second argument: `->for($song, 'rateable')` (sets both `*_id` and `*_type`). Prefer `Rating::factory()->for($user)->for($song, 'rateable')->createOne(['rating' => 5])` over the equivalent `createOne(['user_id' => $user->id, 'rateable_id' => $song->id, 'rateable_type' => $song->getMorphClass(), 'rating' => 5])`.

## Test Class Namespacing
- Unit test classes must mirror the namespace of the class under test. Replace `App\` with `Tests\Unit\` and add a `Test` suffix (e.g. `App\Ai\Services\FavoriteableEntityResolver` → `Tests\Unit\Ai\Services\FavoriteableEntityResolverTest`).
- The test file path must match the namespace (e.g. `tests/Unit/Ai/Services/FavoriteableEntityResolverTest.php`).

## Code Reviews
- When addressing PR review comments, do NOT blindly follow them. Always use your own knowledge and logic to evaluate whether the feedback makes sense. If it doesn't, push back and explain why.
- **Ignore review findings about rare failures.** A failure that needs an unlikely coincidence (a request failing between two others that succeeded, clock skew, a user deleted while holding a link, a sub-second race between background tasks) is not worth a fix, a test, or a review round. Skip it without asking and keep the PR moving. Things users actually do are never edge cases, however fast they do them: rapid skipping, pausing while a song loads, double clicks. Fix those.
- **Never justify proposed work with an unverified claim about an external system.** Before arguing that a change is worth making because some client reads a field, some spec defines it, some service accepts a parameter, or some tool behaves a certain way — go and check. Read the spec page, grep the client's source (`gh search code --repo owner/name 'symbol'`), query the live API. If verifying is not possible, say the claim is unverified **in the same breath as the proposal**, never after the work is built. A rationale that turns out to rest on a guess wastes a review cycle and makes every other claim in the proposal suspect.
- CodeRabbit (and similar bots) split their output across three GitHub layers. Before claiming a review has been addressed, query **all three**:
  - `gh api repos/{owner}/{repo}/pulls/{n}/comments` — inline review comments on specific file/line positions (🟡 Minor / 🟠 Major / 🔴 Critical / ⚠️ Potential issue).
  - `gh api repos/{owner}/{repo}/issues/{n}/comments` — issue-level (conversation) comments. CodeRabbit's PR-level summary lives here, and the **Nitpick comments** are sometimes bundled in a collapsible section inside that summary's body.
  - `gh api repos/{owner}/{repo}/pulls/{n}/reviews` — the review submission bodies. **Outside diff range comments** and standalone **Nitpick comments** land here whenever GitHub won't let the bot anchor a finding inline (the line falls outside the diff hunk, the file was deleted, and similar). The giveaway is a CAUTION block reading `Some comments are outside the diff and can't be posted inline due to platform limitations`.
  - Querying only the first two misses an entire class of findings — precisely the ones GitHub could not anchor inline. Sort by `created_at` / `submitted_at` to find what is new since the last pass, and don't filter review submissions by `state` alone: a submission with no state still carries findings in its `body`.
- **CodeRabbit pauses itself when commits arrive in quick succession, and its check stays green on the stale result.** A passing CodeRabbit check is not evidence that current HEAD was reviewed. Confirm the range it actually covered — its summary comment names it as `between <sha> and <sha>` — and compare the second sha against `git rev-parse HEAD`. When they differ, the newer commits are unreviewed, so ask for a review by commenting `@coderabbitai review` on the PR rather than waiting for one that will never come. That trigger comment is the one PR comment that needs no separate approval; it asks for a review rather than answering one.

## Linting & Static Analysis
- When running lint or static analysis (backend or frontend), fix ALL warnings and errors to ensure 100% clean output — even pre-existing issues unrelated to current changes.
- **Fix the cause a warning points at, never the warning.** When static analysis reports something undefined, unknown, or mistyped, find out why before changing anything. Never add a docblock, `@property`, type, cast, or ignore comment just to make it pass. A missing `@property` on a model attribute is often deliberate — the attribute may be deprecated or internal.
- **Before creating or updating any PR that touches PHP files**, run all backend gates locally and confirm green: `composer cs` (format check), `composer lint` (mago lint), `composer analyze` (phpstan). Do NOT rely on the pre-commit hook alone — it only catches formatting. Lint and static-analysis failures must be caught locally, not by CI, so the PR isn't created/updated red.

## Vite+ Toolchain

This project uses **Vite+**, a unified toolchain wrapping Vite, Vitest, Oxlint, Oxfmt, and more via a single global CLI called `vp`. Run `vp help` for available commands.

### Imports
- Import from `vite-plus` instead of `vite` (e.g. `import { defineConfig } from 'vite-plus'`)
- Import from `vite-plus/test` instead of `vitest` (e.g. `import { describe, expect, it, vi } from 'vite-plus/test'`)
- Do NOT install `vitest`, `oxlint`, or `oxfmt` directly — Vite+ wraps these tools

### Common Pitfalls
- Do not use `vp vitest` or `vp oxlint` — use `vp test` and `vp lint` instead
- `vp test` runs the built-in test command; `vp run test` runs the `test` script from package.json
- Use `vp check` for validation loops (combines fmt + lint + typecheck)
- Prefer `vp check resources/assets` to scope checks to frontend code
