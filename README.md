<p align="center">
  <a href="https://laravelcharter.com/application"><strong>Open the builder →</strong></a>
  &nbsp;·&nbsp;
  <a href="#self-hosting">Deploy it yourself</a>
  &nbsp;·&nbsp;
  <a href="https://github.com/wilsenhc/laravel-charter">Star on GitHub</a>
</p>

![](https://banners.beyondco.de/Charter%20for%20Laravel.png?theme=light&pattern=architect&style=style_1&description=A+visual+command+builder+for+Lerd&md=1&showWatermark=0&fontSize=100px&images=https%3A%2F%2Flaravel.com%2Fimg%2Flogomark.min.svg)

# Charter for Laravel

**Visually configure a Laravel application in PHP, Rust, or Go, or a Laravel package, then generate a ready-to-run command.**

[![CI](https://github.com/wilsenhc/laravel-charter/actions/workflows/ci.yml/badge.svg)](https://github.com/wilsenhc/laravel-charter/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE.md)
[![Hosted at](https://img.shields.io/badge/hosted%20at-laravelcharter.com-ff4154)](https://laravelcharter.com)

Picking the right options for a new Laravel project means holding a long list of CLI flags in your head. Charter turns that list into a form: choose PHP, Rust, or Go, then the services, starter kit, and tooling you want, and copy a single command that scaffolds the project. PHP applications come with [Lerd](https://lerd.sh) already installed and configured.

No account, no install, nothing to clean up.

## What Charter does

Charter is a UI and a thin, transparent layer over Laravel's and Lerd's own tooling. It does not replace the Laravel CLI — it drives `laravel new` through [Lerd](https://lerd.sh), writes a committed `.lerd.yaml`, and shows you the exact script it will run. The package builder still uses the legacy `laravel/installer` because the Laravel CLI does not yet expose a `package` command.

**Two builders, one hosted app:**

| Builder | What it scaffolds |
| --- | --- |
| **[Application builder](https://laravelcharter.com/application)** | Scaffold a PHP, Rust, or Go Laravel application with Lerd services, PHP version, database driver, starter kit, auth provider, testing framework, and feature flags. Rust and Go use Lerd's host-proxy setup and can use the same services. |
| **[Package builder](https://laravelcharter.com/package)** | Bootstrap a Laravel package with the pieces you want — config, routes, views, translations, migrations, assets, commands, facade, and Boost skill — plus author and `vendor/package` metadata. |

Every option the builders expose comes from Laravel's own CLI tooling, so the list stays honest as Laravel grows.

<details>
<summary><strong>Supported options today</strong></summary>

| Option | Values |
| --- | --- |
| Language | PHP, Rust, Go |
| PHP | 8.5, 8.4, 8.3 (PHP only) |
| Database driver | MySQL, MariaDB, PostgreSQL, SQLite, or none |
| Services | MongoDB, Redis, Valkey, Dragonfly, Memcached, Meilisearch, Typesense, Elasticsearch, OpenSearch, Solr, RustFS, Mailpit, RabbitMQ, Soketi, Mercure, Kafka, Beanstalkd, Selenium, Stripe Mock, LocalStack, Floci, Smocker, Gotenberg |
| Starter kits | None, Livewire, Vue, React, Svelte, or a custom starter kit URL |
| Authentication | None, Laravel, or WorkOS |
| Testing | Pest or PHPUnit |
| JavaScript runtime | npm, pnpm, Bun, or Yarn |
| Package features | Config, routes, views, translations, migrations, assets, commands, facade, Boost skill |

</details>

## Try it

Open the builder, configure your options, and copy the command:

```bash
curl -fsSL 'https://laravelcharter.com/application/build?name=my-app&language=php&services=redis&frontend=none&database=postgres&testing=pest&auth=laravel&boost&php=8.5' | bash
```

**→ [laravelcharter.com/application](https://laravelcharter.com/application)**

The script installs the Laravel CLI through Lerd's container. For PHP it scaffolds the application, writes `.lerd.yaml` with your services, and runs Lerd's link and setup steps; for Rust and Go it scaffolds the application, writes a host-proxy `.lerd.yaml`, and starts it through Lerd. It prints the next steps and hands the directory back to you. The site itself only renders the command. Builds requested by non-browser clients (such as `curl` or an MCP agent) are counted anonymously in aggregate — no personal or identifying information is collected, and you can read exactly what is gathered in the [privacy notice](https://laravelcharter.com/privacy).

## Examples

Each link below returns the exact script Charter generates for that configuration. The builder UI does not currently remember your selections in the URL, so pick the same values from the dropdowns if you would rather configure it visually.

**Laravel + PostgreSQL + Redis** — PHP 8.5, PostgreSQL driver, Pest, Boost

```bash
curl -fsSL 'https://laravelcharter.com/application/build?name=my-app&language=php&services=redis&frontend=none&database=postgres&testing=pest&auth=laravel&boost&php=8.5' | bash
```

**Laravel + Vue + authentication + Pest** — PHP 8.5, MySQL, Vue starter kit, Bun, Pest, Boost

```bash
curl -fsSL 'https://laravelcharter.com/application/build?name=my-app&language=php&database=mysql&frontend=vue&javascript=bun&testing=pest&auth=laravel&boost&php=8.5' | bash
```

**Laravel + Livewire class components** — PHP 8.5, MySQL, Livewire with class components, Pest, Boost

```bash
curl -fsSL 'https://laravelcharter.com/application/build?name=my-app&language=php&database=mysql&frontend=livewire&livewire-class-components&testing=pest&auth=laravel&boost&php=8.5' | bash
```

**Laravel for Rust with Bun** — Rust beta, Bun, PostgreSQL, Redis

```bash
curl -fsSL 'https://laravelcharter.com/application/build?name=my-app&language=rust&javascript=bun&services=redis&database=postgres' | bash
```

**Laravel for Go with npm** — Go beta, npm frontend tooling, PostgreSQL

```bash
curl -fsSL 'https://laravelcharter.com/application/build?name=my-app&language=go&javascript=npm&database=postgres' | bash
```

**A package with commands, migrations, routes, and config** — PHP 8.5

```bash
curl -fsSL 'https://laravelcharter.com/package/build?name=my-package&features=config,routes,migrations,commands&php=8.5' | bash
```

> **Review before you pipe.** The generated output is a `bash` script served over HTTPS. Read it, or swap `| bash` for `curl -o build.sh && less build.sh`, if that is your habit.

## Use it from your AI agent (MCP)

Charter ships a [Model Context Protocol](https://modelcontextprotocol.io) server so an agent can scaffold projects through the same code path as the web UI.

- **Endpoint:** `https://laravelcharter.com/mcp/charter`
- **Tools:** `build-application`, `build-package`

Setup instructions for Claude Code, Claude Desktop, and other MCP clients are on the [MCP page](https://laravelcharter.com/mcp). The server is also part of this codebase — see [`app/Mcp`](app/Mcp) — so you can self-host it alongside Charter.

## Learn the options

- **[Glossary](https://laravelcharter.com/glossary)** — what each service, starter kit, and tool actually does.
- **[Comparisons](https://laravelcharter.com/compare/mysql-vs-pgsql)** — MySQL vs MariaDB vs PostgreSQL, Redis vs Valkey, Pest vs PHPUnit, and more.
- **[Usage statistics](https://laravelcharter.com/stats)** — anonymous aggregate counts of what the community builds. No personal data is collected.

## Self-hosting

Charter is MIT licensed and you can run it yourself. **[deployment.md](docs/deployment.md) is the canonical, tested deployment guide** — it covers Laravel Cloud, which is what `laravelcharter.com` runs on: database, runtime, the queue worker, environment variables, domains, backups, upgrades and rollback.

The short version:

1. Provision a **PostgreSQL** database. SQLite does not work in production — its filesystem is ephemeral and resets on every deploy.
2. Set the **PHP version to 8.5** and turn **Use Octane as runtime** on.
3. **Replace the build command** so it uses Bun instead of npm — Cloud defaults to npm for Laravel apps, and a `bun.lock` alone will not change that.
4. Add a deploy command that runs `php artisan migrate --force` and the two content seeders.
5. Add a **queue worker** background process for the anonymous build-statistics jobs.

Two things worth knowing before you start:

- Local development runs on [Lerd](https://lerd.sh); `.lerd.yaml` is the committed environment description. It is not a production recipe, and should not be deployed as one.
- If you deploy somewhere other than Laravel Cloud, the [runtime requirements](docs/deployment.md#runtime-requirements) still apply — Charter needs a web process, one queue worker, and no task scheduler at all.

If you deploy Charter yourself, please [open an issue](https://github.com/wilsenhc/laravel-charter/issues) describing what you had to work around — it directly shapes the guide.

## Development setup

> For contributors and maintainers. To *use* Charter, you do not need any of this — open [laravelcharter.com](https://laravelcharter.com/application) and copy the command.

### Requirements

- [Lerd](https://lerd.sh) 2.0+ — this project runs on Lerd, and `.lerd.yaml` is committed
- **PHP 8.5** — pinned in `.php-version`; CI runs the suite on both 8.5 and 8.6
- [Laravel 13](https://laravel.com) and [Composer 2](https://getcomposer.org)
- [Bun](https://bun.sh) — this project uses Bun, not npm
- A database for the app, and one for the test suite (see `.env.testing`).

### Setup

```bash
lerd link          # registers the site and provisions the services in .lerd.yaml
lerd env           # writes the Lerd connection values into .env
composer setup     # composer install, key:generate, migrate, bun install, bun build
```

`lerd start` brings the services back after a reboot.

#### Using a different database

The committed `.lerd.yaml` uses PostgreSQL. Change the `services` list (for example `mysql`, `mariadb`, or `sqlite`) and re-run:

```bash
lerd link
lerd env
```

Lerd creates the site database and its test database on link.

### Running the app

```bash
composer run dev
```

Starts the PHP server, a queue listener, log tailing, and the Vite dev server together.

### Tests, linting, and types

```bash
composer run test        # Pint check → PHPStan → Pest (the full gate)
php artisan test         # tests only
php artisan test --filter=BuildApplicationControllerTest   # one test
```

`composer run test` runs Pint and PHPStan **before** the suite, so it fails on style and static-analysis problems as well as test failures.

The suite runs against the database named in `.env.testing`, which is git-ignored. Point it at a database you are happy for the suite to reset.

### Frontend

```bash
bun run lint          # ESLint, with --fix
bun run format        # Prettier, writes changes
bun run types:check   # vue-tsc
```

### Everything CI checks

```bash
composer run ci:check
```

### Regenerating IDE helper files

`composer run test` and PHPStan read `_ide_helper_models.php`, which is generated and git-ignored. If PHPStan reports errors about model properties that look wrong, regenerate it first:

```bash
composer run helpers
```

## Contributing

Contributions are welcome — translations, new services and starter kits, documentation, tests, and accessibility work are all useful. See **[CONTRIBUTING.md](CONTRIBUTING.md)** for the full guide, and start with issues labelled [`good first issue`](https://github.com/wilsenhc/laravel-charter/labels).

## Project status

Charter is actively maintained and in use in production at [laravelcharter.com](https://laravelcharter.com). The application builder, package builder, and MCP server are stable and covered by tests. Self-hosting is documented in [deployment.md](docs/deployment.md). For anything not covered here, [open an issue](https://github.com/wilsenhc/laravel-charter/issues).

## Support

Charter is free and MIT licensed, and it always will be — sponsoring buys maintenance time, never features.

[![PayPal](https://img.shields.io/badge/support%20me-PayPal-003087?logo=paypal)](https://paypal.me/wilsenjhc)

## License

The MIT License (MIT). Please see [LICENSE.md](LICENSE.md).

## Acknowledgements

This project is not a fork but builds upon the ideas and implementations of two projects:

- [laravel/sail-server](https://github.com/laravel/sail-server) — the official Laravel Sail server package.
- [rogerio-pereira/laravel-sailor](https://github.com/rogerio-pereira/laravel-sailor) — a community project for scaffolding Laravel Sail applications.

We give credit where it's due and recognize the contributions of the original authors.

## Credits

- [All Contributors](https://github.com/wilsenhc/laravel-charter/graphs/contributors)

## Security

If you discover a security vulnerability, please [open an issue](https://github.com/wilsenhc/laravel-charter/issues) rather than posting publicly.
