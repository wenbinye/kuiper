# Repository Guidelines

## Project Structure & Module Organization
- `src/` contains the framework source (DI, web, RPC, cache, logger, reflection, serializer, swoole). Entry points/config live in `src/Application.php`, `src/config.php`, `src/container.php`.
- `tests/` holds PHPUnit tests; file names end with `*Test.php`.
- `docs/` contains documentation; `README.md` links to external docs.
- `vendor/` is Composer-managed dependencies (not hand-edited).

## Build, Test, and Development Commands
- `composer install` installs dependencies (PHP 8.1+ required).
- `composer test` runs the full PHPUnit suite (same as `./vendor/bin/phpunit`).
- `composer test:unit` runs only the unit test suite.
- `composer test:integration` runs the integration suite.
- `composer test:coverage` generates HTML coverage in `coverage/`.
- `./vendor/bin/php-cs-fixer fix` formats code to the project standard.
- `./vendor/bin/php-cs-fixer fix --dry-run --diff` checks formatting without changes.

## Coding Style & Naming Conventions
- PHP 8.1+ features are expected; all PHP files must include `declare(strict_types=1);`.
- Follow Symfony-style formatting via PHP-CS-Fixer (`.php-cs-fixer.dist.php`).
- Use short array syntax `[]` and typed parameters/returns.
- Prefer PHP 8 Attributes for framework metadata (e.g., `#[Component]`, `#[Controller]`).

## Testing Guidelines
- Framework: PHPUnit (see `phpunit.xml`).
- Tests extend `kuiper\TestCase` and live under `tests/`.
- Naming: `*Test.php` with class names matching file names.
- Run a single test file with `./vendor/bin/phpunit tests/path/to/ExampleTest.php`.

## Commit & Pull Request Guidelines
- Commit messages follow an emoji + type prefix, e.g., `✨ feat: ...`, `♻️ refactor: ...`, `📝 docs: ...`.
- Keep commits focused; include tests or docs when behavior changes.
- PRs should include a short summary, linked issues (if any), and test results or reasoning when tests are skipped.

## Configuration & Environment
- Key env vars: `APP_ENV`, `APP_NAME`, `APP_CONFIG_FILE`, `APP_CONTAINER_CONFIG`, `LOGGING_PATH`.
- `.env` may be used for local overrides; avoid committing secrets.
