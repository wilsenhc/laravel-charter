---
name: update-build
description: "Keeps the generated application and package scripts in sync with the Laravel CLI, the legacy Laravel installer, Lerd, the Rust/Go Lerd framework definitions, and the Lerd service catalogue. Use when the Laravel CLI, the Laravel installer, Lerd, a Lerd framework, or the Lerd service store changes."
license: MIT
metadata:
  author: wilsenhc
---

# Update Build Stubs

Charter generates four scripts:

| Script | Action |
|---|---|
| `resources/stubs/build-application-php.sh` | `app/Actions/BuildApplicationScriptAction.php` |
| `resources/stubs/build-application-rust.sh` | `app/Actions/BuildApplicationScriptAction.php` |
| `resources/stubs/build-application-go.sh` | `app/Actions/BuildApplicationScriptAction.php` |
| `resources/stubs/build-package.sh` | `app/Actions/BuildPackageScriptAction.php` |

Every script targets Lerd.

A step is complete only when every affected stub, action, request, controller, MCP description, locale, seeder, migration, and test is updated and the verification block passes.

## Sources of truth

| Area | Read |
|---|---|
| Laravel CLI (new) | Source: <https://github.com/laravel/cli> — `src/new/php.rs` (`PhpOptions`), `src/new/starter.rs`, `src/main.rs`, `AGENTS.md`. Tags and release notes: <https://github.com/laravel/cli-releases>. Installed host binary: `laravel --version` (starts with `Laravel CLI`) |
| Laravel installer (legacy) | `vendor/laravel/installer/src/NewCommand.php` (`configure()`), `PackageCommand.php`, `composer show laravel/installer` |
| Lerd CLI | `lerd --version`, `lerd new --help`, `lerd worker --help`, `lerd service search`, `lerd framework list` |
| Lerd frameworks | `~/.local/share/lerd/frameworks/laravel@13.yaml`, `laravel-rust@0.yaml`, `laravel-go@0.yaml` |
| Lerd service store | `lerd service search`, `~/.local/share/lerd/service-presets`, `~/.config/lerd/services`, `lerd-env/services` |
| Builder contract | `BuildOptions`, `BuildShowRequest`, `BuildApplicationController`, `BuildApplicationTool`, `BuildApplication.vue` |
| Stats | `ApplicationStatsSeeder`, `database/migrations/*_add_*_services.php`, `StatsController` |
| One-time data | `operations/`, `php artisan operations:status`, `directorytree/operations` |

## 1. Refresh the contracts

```bash
composer show laravel/installer
laravel --version
lerd --version
lerd service search
lerd framework list
```

`laravel --version` is the new CLI when it starts with `Laravel CLI`; a legacy installer reports an installer version. Run `composer update laravel/installer` when the installer changes. Run `lerd framework update` when a framework definition changes. Lerd is the source of truth for services and the Rust/Go host-proxy setup.

There are two Laravel scaffolders and they are not interchangeable:

- **Laravel CLI (new, Rust binary).** Scaffolds PHP, Rust, and Go from one `laravel new`, runs app commands, and has agent mode. Source is `laravel/cli`; only its tags, installers, and release notes live in `laravel/cli-releases`. It has no `package` command and, on purpose, no `--git`, `--branch`, `--dev`, `--github`, `--organization`, or pnpm/Bun/Yarn options.
- **Laravel installer (legacy, Composer package).** The package Charter actually installs with `lerd composer global require laravel/installer`. It owns `laravel package` and is what a generated script's `laravel new` runs today.

Charter currently drives the legacy installer for both builders. The new CLI is the direction of travel for `laravel new`; when the stubs move to it, pass `--php`, `--rust`, or `--go` to skip the language prompt, and note that agent mode skips every prompt and prints one JSON line instead.

## 2. Review the Laravel CLI and installer

For PHP, read `src/new/php.rs` (`PhpOptions`) in `laravel/cli`; it is a port of `NewCommand::configure()` and drifts on purpose. For packaging, read `PackageCommand::configure()` in the installed legacy installer. Compare both against `BuildOptions` and the action.

Current `laravel new` contract (installer v5.33; identical set in Laravel CLI 0.5.x minus the noted omissions):

```text
--dev --git --branch --github --organization
--database=mysql|mariadb|pgsql|sqlite|sqlsrv
--react --svelte --vue --livewire --livewire-class-components
--workos --teams --no-authentication
--pest --phpunit
--npm --pnpm --bun --yarn --no-node
--boost --no-boost --using[=URL]
--force
```

The Laravel CLI port drops `--dev`, `--git`, `--branch`, `--github`, `--organization`, `--pnpm`, `--bun`, and `--yarn`; those will not come back (see its `AGENTS.md`). It adds `--php`, `--rust`, and `--go`. Charter keeps its own package-manager step, so the dropped pnpm/Bun/Yarn flags change nothing.

Charter passes `--no-node` and `--no-interaction` itself. It does not pass `--database` because Lerd owns the database, does not pass a PHP-version flag because neither scaffolder has one, and does not pass `--devcontainer` because Lerd has no devcontainer feature. It preserves starter kit, auth, testing, teams, boost, WorkOS, Livewire class components, and `--using`.

If either scaffolder adds a PHP-version flag, prefer it over the temporary `.php-version` directory. Neither is expected to add a package-manager flag.

## 3. Review the PHP stub

`build-application-php.sh` must keep this order:

1. Verify `lerd` exists and is 2.0+.
2. `lerd status` / `lerd start`.
3. Ensure `laravel` is available with `lerd composer global require laravel/installer --no-interaction < /dev/null`.
4. Create a temporary directory with `.php-version` set to the selected PHP, run `laravel new <name>` inside it, then move the project to the target.
5. Run `laravel new` with `< /dev/null`, `--no-node`, and the selected flags.
6. Keep a partial scaffold when `laravel new` fails; continue when the directory exists but the exit code is non-zero.
7. Write `.lerd.yaml` (`php_version`, `framework`, `secured`, `js_runtime` for Bun, `services`).
8. `lerd link < /dev/null`, then `lerd restart < /dev/null`.
9. Install dependencies with the selected package manager.
10. `lerd setup --skip-open < /dev/null`.
11. Start every worker with `lerd worker list` + `lerd worker start`.

Every child command that can read stdin must be redirected from `/dev/null`. Without this, `curl | bash` feeds the remaining script to the child and the parent exits at EOF.

## 4. Review the Rust and Go stubs

Read the framework definitions:

- `laravel-rust@0.yaml`: `dev_server.create`, `command`, `port`, `env.services`, `workers`, `setup`, `doctor`.
- `laravel-go@0.yaml`: same shape.
- `laravel@13.yaml`: PHP services and workers.

The stubs must match:

- `dev_server.create` → the `npx --yes giget@2 gh:laravel/<rust|go>#0.x` line.
- `dev_server.command` / `port` → the `.lerd.yaml` `proxy.command` / `proxy.port`.
- `env.services` → no stub change; Lerd's env writer handles it.
- `workers` → no hardcoded list; `lerd worker list` starts what the framework exposes.
- `setup` → the explicit migrate command (`cargo run -- migrate`, `go run . migrate`).

After `lerd link --yes` and `lerd restart`, install dependencies, run `lerd setup`, migrate, then start every worker.

The new Laravel CLI can also scaffold Rust and Go (`laravel new --rust` / `--go`), but it knows nothing about Lerd. Charter keeps using Lerd's `dev_server.create` host-proxy contract so the generated `.lerd.yaml`, services, and workers come from the framework definition, not from the CLI.

## 5. Review the Lerd service catalogue

`lerd service search` is authoritative. Compare every name with:

- `BuildOptions::SERVICE_NAMES` — services shown as chips.
- `BuildOptions::DATABASE_SERVICES` — the primary database select.
- `BuildOptions::SERVICE_LABELS` and `SERVICE_GROUPS`.
- `resources/js/locales/{en,es}.json` — `form.service_groups.<group>`.

Rules:

- Primary SQL databases and their variants belong in `DATABASE_SERVICES` and `AVAILABLE_DATABASE_DRIVERS`: `mysql`, `mariadb`, `postgres`, `postgres-pgvector`, `postgres-timescaledb`, `sqlite`.
- `sqlite` has no Lerd service.
- Secondary databases Laravel does not use as its primary connection (ClickHouse) belong in `SERVICE_NAMES`.
- `mongo` is a service because Laravel has no standard MongoDB driver.
- Admin UIs (`adminer`, `phpmyadmin`, `pgadmin`, `redisinsight`, `mongo-express`, `elasticvue`, `kafka-ui`, `opensearch-dashboards`, `typesense-dashboard`) go in the `admin` group. They have no `env_vars`; Lerd only starts them.
- Use the preset's `label` for casing (`ClickHouse`, `phpMyAdmin`, `pgAdmin`, `OpenSearch Dashboards`).

Charter accepts only current Lerd names. Legacy names are data, not API aliases: old build URLs using `pgsql`, `mongodb`, `mailtrap-local`, or `minio` are rejected. Do not add an alias to `BuildOptions`.

One-time data changes belong in `operations/`, never in `app/Actions`. Generate one with `php artisan make:operation <name>`, implement `handle(Command $command)`, and run it with `php artisan operations:run` (or `--force` in production). Completed files are recorded in the `operations` table and skipped later; never edit a completed filename.

The current rename operation is `operations/2026_12_08_211004_rename_legacy_stat_services.php`. It maps `pgsql` → `postgres`, `mongodb` → `mongo`, `minio` → `rustfs`, and `mailtrap-local` → `mailpit`, merging `application_services` rows, moving their stats pivot rows, and updating `application_stats.database_driver`. A future rename is a new operation, not an alias and not an edit to this completed file.

When a service is added:

1. Add it to `SERVICE_NAMES` or `DATABASE_SERVICES`.
2. Add its label and group.
3. Add the group label to both locale files if the group is new.
4. Add a migration that inserts the name into `application_services`:

   ```php
   DB::table('application_services')->updateOrInsert(
       ['name' => $name],
       ['created_at' => now(), 'updated_at' => now()],
   );
   ```

   Keep old rows: historical stats reference them. A new migration is required for existing databases; editing the original create migration only helps fresh installs.

5. Update `ApplicationStatsSeeder`:
   - `firstOrCreate` every current service name.
   - Filter the collection to `BuildOptions::AVAILABLE_SERVICES`.
   - Add an explicit popularity percentage in `pickServices`.
   - Seed `database_driver` with the database variants.
   - Attach services to every language, not only PHP.
6. Regenerate `resources/js/build/index.ts` with `php artisan generate:build-options`.
7. Update generator, action, controller, MCP, and stats tests.

## 6. Review the package stub

`build-package.sh` runs `laravel package` through the `laravel` shim. Keep the PHP pin in a temporary `.php-version` directory and redirect stdin from `/dev/null`. The new Laravel CLI has no `package` command, so this stays on the legacy installer until it gains one.

Arguments are built with `set --`; each metadata value is escaped by `BuildPackageScriptAction::quote()` for double-quoted shell context. Do not reintroduce a prebuilt `$options` string or `\"` fragments. Features are filtered against `AVAILABLE_PACKAGE_FEATURES`.

Current `laravel package` contract:

```text
--config --routes --views --translations --migrations --assets
--commands --facade --boost-skill
--author-name --author-email --package-name --package-name-human
--package-description --vendor-namespace --class-name
--force
```

## 7. Verify

```bash
sh -n resources/stubs/build-application-php.sh
sh -n resources/stubs/build-application-rust.sh
sh -n resources/stubs/build-application-go.sh
sh -n resources/stubs/build-package.sh

php artisan test --compact tests/Feature/Actions/BuildApplicationScriptActionTest.php
php artisan test --compact tests/Feature/Actions/BuildPackageScriptActionTest.php
php artisan test --compact tests/Feature/BuildApplicationControllerTest.php
php artisan test --compact tests/Feature/BuildPackageControllerTest.php
php artisan test --compact tests/Feature/McpServerTest.php
php artisan test --compact tests/Feature/WebMcpEndpointTest.php
php artisan test --compact tests/Feature/RecordApplicationBuildStatJobTest.php
php artisan test --compact tests/Feature/Operations
php artisan test --compact

php artisan operations:status
bun run types:check
bun run check
bun run build
vendor/bin/pint --dirty --format agent
composer analyze
```

Run real scaffolds in `/home/wilsenhc/Projects/CharterTests` for PHP, Rust, and Go. Confirm:

- PHP: app created and linked, `lerd setup` completes, workers start.
- Rust: `cargo check` and `cargo run -- migrate` succeed, the site returns 200.
- Go: `go run . migrate` succeeds, the site returns 200.
- All three: `.lerd.yaml` contains the selected services, `lerd restart` left the runtime on the current directory, and every worker is running.

## Current service catalogue

Databases: `mysql`, `mariadb`, `postgres`, `postgres-pgvector`, `postgres-timescaledb`, `sqlite` (no service).

Services:

- `databases`: `mongo`, `clickhouse`
- `cache`: `redis`, `valkey`, `dragonfly`, `memcached`
- `search`: `meilisearch`, `typesense`, `elasticsearch`, `opensearch`, `solr`
- `storage`: `rustfs`
- `mail`: `mailpit`, `spamassassin`
- `messaging`: `rabbitmq`, `soketi`, `mercure`, `kafka`, `beanstalkd`
- `testing`: `selenium`, `stripe-mock`, `localstack`, `floci`, `smocker`
- `admin`: `adminer`, `phpmyadmin`, `pgadmin`, `redisinsight`, `mongo-express`, `elasticvue`, `kafka-ui`, `opensearch-dashboards`, `typesense-dashboard`
- `other`: `gotenberg`, `mosparo`, `umami`
