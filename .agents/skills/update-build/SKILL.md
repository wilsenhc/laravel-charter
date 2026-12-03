---
name: update-build
description: "Keeps the application and package build stubs in sync with Laravel's CLI tooling. Run this when Laravel CLI changes `laravel new`, when `laravel/installer` changes `laravel package`, or when Sail changes `sail:install`."
license: MIT
metadata:
  author: wilsenhc
---

# Update Build Stubs

There are two independent tracks:

- **Application Build** — `resources/stubs/build-application-php.sh`, `build-application-rust.sh`, and `build-application-go.sh`, driven by `app/Actions/BuildApplicationScriptAction.php`.
- **Package Build** — `resources/stubs/build-package.sh`, driven by `app/Actions/BuildPackageScriptAction.php`. This track still uses the legacy `laravel/installer` Composer package because Laravel CLI v0.4.0 has no `laravel package` command.

Each track has its own options, controller method, form request, frontend page, and tests. Run the workflow below for **each track separately**.

## Application track: Laravel CLI

### 1. Identify the CLI version

Laravel CLI is not a Composer dependency, so `composer.lock` is not the source of truth.

```bash
curl -fsSL https://api.github.com/repos/laravel/cli-releases/releases/latest | jq -r '.tag_name'
```

Record the version in the report. `https://laravel.com/install.sh` installs the latest release, so the version currently delivered to users is the latest GitHub release.

### 2. Read the release artifacts

Download the release asset for the current platform into a temporary directory. Verify it against the release checksum, then read:

- `README.md` inside the release archive.
- `laravel --version`.
- `laravel --help`.
- `laravel new --help`.

The release archive, README, and `--help` output are the public contract. There is no source repository to read. Use `strings` only to discover hints such as agent-mode environment variables; never treat a string as a supported option.

### 3. Capture the contract

Save the full `laravel new --help` output for the current version. Compare it with the previous snapshot before changing the stubs. The useful facts are:

- option names and value types,
- possible values for `--database`,
- whether a package-manager flag exists,
- whether `--no-interaction` exists,
- language flags (`--php`, `--rust`, `--go`),
- the agent-mode environment variables documented in the release README.

`--php` is the language flag, not a PHP version selector. PHP versions are passed to `sail:install`.

### 4. Compare against the application builder

Read:

- `app/Actions/BuildApplicationScriptAction.php`
- `app/Enums/BuildOptions.php`
- `app/Http/Requests/BuildShowRequest.php`
- `app/Http/Controllers/BuildApplicationController.php`
- `app/Mcp/Tools/BuildApplicationTool.php`
- `resources/stubs/build-application-php.sh`
- `resources/stubs/build-application-rust.sh`
- `resources/stubs/build-application-go.sh`
- `resources/js/pages/Build/Application.vue`
- `resources/js/build/index.ts` (generated)
- `tests/Feature/Actions/BuildApplicationScriptActionTest.php`
- `tests/Feature/BuildApplicationControllerTest.php`
- `tests/Feature/McpServerTest.php`
- `tests/Feature/WebMcpEndpointTest.php`

Compare every supported CLI option with what Charter emits. Also confirm the inverse: Charter must not emit a flag the CLI no longer supports.

For Rust and Go, the CLI currently exposes only the language flag. Charter must not emit PHP-only flags for those languages, even if the CLI accepts them in PHP mode.

### 5. Review the package-manager behavior

Laravel CLI currently scaffolds PHP with `--no-node` and leaves package installation to Sail. Rust and Go are scaffolded and built with npm. Charter converts Rust/Go to pnpm, Yarn, or Bun after `laravel new`.

When the CLI adds package-manager flags, prefer them over post-scaffold conversion and remove the conversion code.

### 6. Review the PHP/Sail boundary

`app/Actions/BuildApplicationScriptAction.php` builds the PHP flag string. `build-application-php.sh` installs the CLI, runs `laravel new --php`, installs Sail, and runs the selected package manager through Sail.

Do not pass a package-manager flag to `laravel new` unless `laravel new --help` lists it.

### 7. Verify in Docker

At minimum, run a no-TTY scaffold in the target image:

```bash
docker run --rm \
  --user root \
  -e OPENCODE=1 \
  -e LARAVEL_CLI_NO_MODIFY_PATH=1 \
  -v /tmp/charter-cli-review:/opt \
  -w /opt \
  serversideup/php:8.5-cli \
  bash -c "curl -fsSL https://laravel.com/install.sh | sh && \$HOME/.laravel/bin/laravel new check-app --php --no-node --no-boost"
```

Then verify the created directory contains `artisan`. Use the same approach for Rust and Go with `--rust` / `--go`, checking `Cargo.toml` / `go.mod`.

Agent mode is what makes the Docker run non-interactive. If the CLI changes how it detects an agent, update the environment variable used by the stubs.

### 8. Update tests and copy

When an option is added, removed, or renamed, update:

- `BuildOptions`, request validation, controller payload, action flags.
- PHP/Rust/Go stub if the option affects the script.
- MCP schema, validation, descriptions, and WebMCP examples.
- English and Spanish locale strings.
- Application statistics if the option is recorded.
- Action, controller, MCP, stats, and generator tests.

Run the narrow tests first, then the full suite:

```bash
php artisan test --compact tests/Feature/Actions/BuildApplicationScriptActionTest.php
php artisan test --compact tests/Feature/BuildApplicationControllerTest.php
php artisan test --compact tests/Feature/McpServerTest.php
php artisan test --compact tests/Feature/WebMcpEndpointTest.php
php artisan test --compact
bun run types:check
bun run check
bun run build
vendor/bin/pint --dirty --format agent
composer analyze
```

## Package track: legacy laravel/installer

### 1. Upgrade packages

```bash
composer upgrade laravel/installer laravel/sail
```

### 2. Check if versions changed

Read `composer.lock` entries for `laravel/installer` and `laravel/sail`. If neither `version` nor `source.reference` changed, stop here.

### 3. Read vendor command files

- `vendor/laravel/installer/src/PackageCommand.php` — `configure()` method for `laravel package`.
- `vendor/laravel/installer/src/stubs/package/configure.php` — flags passed through to the package skeleton.
- `vendor/laravel/sail/src/Console/InstallCommand.php` — `$signature` for `sail:install`.

### 4. Compare against the package builder

Read `resources/stubs/build-package.sh` and `app/Actions/BuildPackageScriptAction.php`. Compare every package option and metadata flag. Note whether each option is a feature badge or a metadata input.

The package builder must continue to install `laravel/installer` until Laravel CLI exposes a package command.

### 5. Verify

```bash
php artisan test --compact tests/Feature/Actions/BuildPackageScriptActionTest.php
php artisan test --compact tests/Feature/BuildPackageControllerTest.php
```

## Reviewing a binary-only release

Because there is no Laravel CLI source repository, review it as a release contract:

1. Pin the release tag used for the review.
2. Download the matching binary archive and checksum.
3. Snapshot `--version`, `--help`, and `new --help`.
4. Diff the snapshot against the previous release.
5. Run one real scaffold per language in Docker.
6. Report removed, added, and renamed options, and any newly required environment variable or toolchain.

A scheduled check can fetch the latest release tag, download the binary, and compare its help snapshot with the committed one. That turns an otherwise manual review into a reviewable diff when Laravel ships a new CLI.

## Current options status

### `laravel new` (Laravel CLI v0.4.0)

| Option | Type | Handled in Charter |
|---|---|---|
| `name` | argument (OPTIONAL) | Yes — `$name` |
| `--php` | VALUE_NONE | Yes — selects the PHP stub |
| `--rust` | VALUE_NONE | Yes — selects the Rust stub |
| `--go` | VALUE_NONE | Yes — selects the Go stub |
| `--database` | VALUE_REQUIRED | Yes — PHP only |
| `--react` | VALUE_NONE | Yes — PHP only |
| `--svelte` | VALUE_NONE | Yes — PHP only |
| `--vue` | VALUE_NONE | Yes — PHP only |
| `--livewire` | VALUE_NONE | Yes — PHP only |
| `--livewire-class-components` | VALUE_NONE | Yes — PHP only |
| `--workos` | VALUE_NONE | Yes — PHP only |
| `--teams` | VALUE_NONE | Yes — PHP only |
| `--no-authentication` | VALUE_NONE | Yes — PHP only |
| `--pest` | VALUE_NONE | Yes — PHP only |
| `--phpunit` | VALUE_NONE | Yes — PHP only |
| `--npm` | VALUE_NONE | No — package manager is applied after scaffolding |
| `--no-node` | VALUE_NONE | Yes — PHP only |
| `--boost` / `--no-boost` | VALUE_NONE | Yes — PHP only |
| `--using` | VALUE_OPTIONAL | Yes — PHP only |
| `--force` / `-f` | VALUE_NONE | No — intentionally ignored |

Removed from the old installer contract: `--dev`, `--git`, `--branch`, `--github`, `--organization`, `--pnpm`, `--yarn`, `--bun`, and `--no-interaction`.

### `laravel package` (legacy Laravel Installer)

| Option | Type | Handled in Charter |
|---|---|---|
| `name` | argument (OPTIONAL) | Yes — `$name` |
| `--force` / `-f` | VALUE_NONE | No — intentionally ignored |
| `--config` | VALUE_NONE | Yes — feature badge |
| `--routes` | VALUE_NONE | Yes — feature badge |
| `--views` | VALUE_NONE | Yes — feature badge |
| `--translations` | VALUE_NONE | Yes — feature badge |
| `--migrations` | VALUE_NONE | Yes — feature badge |
| `--assets` | VALUE_NONE | Yes — feature badge |
| `--commands` | VALUE_NONE | Yes — feature badge |
| `--facade` | VALUE_NONE | Yes — feature badge |
| `--boost-skill` | VALUE_NONE | Yes — feature badge |
| `--author-name` | VALUE_REQUIRED | Yes — metadata input |
| `--author-email` | VALUE_REQUIRED | Yes — metadata input |
| `--package-name` | VALUE_REQUIRED | Yes — metadata input |
| `--package-name-human` | VALUE_REQUIRED | Yes — metadata input |
| `--package-description` | VALUE_REQUIRED | Yes — metadata input |
| `--vendor-namespace` | VALUE_REQUIRED | Yes — metadata input |
| `--class-name` | VALUE_REQUIRED | Yes — metadata input |

> Note: the package skeleton `configure.php` also defines tool options (`--dependabot`, `--issue-template`, `--changelog`, `--funding`, `--security-policy`). `laravel package` does not pass these, and a non-interactive run selects all tools. Charter cannot toggle them until the installer exposes them as `laravel package` options.

### `sail:install` (Laravel Sail)

| Option | Handled in Charter |
|---|---|
| `--with` | Yes — `$with` |
| `--devcontainer` | Yes — `$devcontainer` |
| `--php` | Yes — `$php` |
