# Contributing to Simple Machines Forum

Thank you for your interest in contributing to Simple Machines Forum (SMF)!
Bug reports, bug fixes, tests, documentation improvements and translations are all welcome.

This guide describes the contribution workflow for SMF 3.0. For more detailed development conventions, see [AGENTS.md](AGENTS.md) and the [development environment guide](.dev/README.md).

## Where to contribute

- **Bug reports:** use the [GitHub issue tracker](https://github.com/SimpleMachines/SMF/issues/new/choose). Search existing issues and pull requests first, including changes to the affected files. Report one bug per issue.
- **Feature requests:** use the [feature requests board](https://www.simplemachines.org/community/index.php?board=3.0) on the SMF community forum.
- **Support questions:** use the [SMF community forum](https://www.simplemachines.org/community/index.php#category_3).
- **Security vulnerabilities:** report privately using the [SMF security form](https://www.simplemachines.org/about/smf/security.php). See [SECURITY.md](SECURITY.md) for other reporting options. Do not disclose vulnerabilities in public issues or pull requests.
- **Translations:** see the project's [Crowdin configuration](.github/crowdin.yml) and the translation workflow described there and in the repository workflows.

A useful bug report includes the steps to reproduce the problem, expected and actual behaviour, SMF version or Git revision, PHP version, database engine and version, and relevant logs. Remove credentials and personal information before sharing logs.

## Development setup

The main development branch is `release-3.0`. The `release-2.1` branch is maintained separately for SMF 2.1. The instructions below apply to `release-3.0`.

SMF 3.0 requires PHP 8.4 or newer and Composer 2. Both MySQL and PostgreSQL are supported.

1. Fork the [SMF repository](https://github.com/SimpleMachines/SMF) on GitHub.
2. Clone your fork and create a branch from `release-3.0`:

   ```bash
   git clone https://github.com/YOUR-USERNAME/SMF.git
   cd SMF
   git remote add upstream https://github.com/SimpleMachines/SMF.git
   git fetch upstream
   git switch -c my-change upstream/release-3.0
   ```

3. Install dependencies, including development tools:

   ```bash
   composer install --dev
   ```

   If `COMPOSER_NO_DEV` is set in your environment, ensure development dependencies are enabled.

Alternatively, use the repository's Docker development environment:

```bash
docker compose up -d --build
```

The default local endpoints are:

| Service | Address |
| --- | --- |
| SMF installer | http://localhost:8080/install.php |
| Adminer | http://localhost:8081 |
| Mailpit | http://localhost:8025 |
| MySQL | localhost:3307 |
| PostgreSQL | localhost:5433 |

See [.dev/README.md](.dev/README.md) for setup, database selection and test commands. Use a disposable development installation, not a production forum, for testing.

## Making changes

- Keep each branch focused on one logical change. Avoid unrelated formatting changes or refactoring.
- Follow the existing coding conventions, [EditorConfig](.editorconfig) and [PHP-CS-Fixer configuration](.php-cs-fixer.dist.php).
- Keep PHP code compatible with the supported PHP versions and database engines. Test SQL changes on both MySQL and PostgreSQL.
- Do not edit dependencies in `vendor/` directly. Update the appropriate dependency in `composer.json`, run Composer and include the corresponding `composer.lock` changes.
- For database schema changes, consider both fresh installations and upgrades of existing forums. Follow the migration guidance in [AGENTS.md](AGENTS.md).
- Do not commit local configuration, passwords, database dumps or other sensitive information.

## Testing your changes

Run the relevant checks before committing. The repository provides these Composer scripts:

```bash
composer lint
composer test-unit
composer test
```

To fix coding style issues, run `composer lint-fix` and review the resulting diff. The lint scripts use shell syntax that does not work in native Windows shells; use an appropriate Unix-like environment or the development container.

Where the affected code can be tested, add or update an automated test. For a bug fix, a regression test should fail before the fix and pass afterwards. If automated coverage is not practical, explain why and describe the manual verification in the pull request.

Integration and HTTP tests require an installed test forum. The repository provides scripts for running against both database engines:

```bash
.dev/test.sh
.dev/test.sh --engine postgresql
.dev/test.sh --docker
```

A successful local `composer test` run without an installed forum can include skipped integration or HTTP tests. Do not describe skipped tests as passed. Review the [test guidance](AGENTS.md#verifying-a-change) and the [CI workflow](.github/workflows/phpunit.yml) for details.

Manually verify the affected behaviour where appropriate, including relevant error logs. For database migrations, test fresh installation, upgrades and safe repeated execution. Keep tests portable across Windows and Linux.

## Signing off commits

SMF requires contributors to sign off their commits under the [Developer Certificate of Origin (DCO)](DCO.txt). A sign-off confirms that you have the right to submit your contribution under the project's applicable licence.

Use the `-s` option when committing:

```bash
git add path/to/changed-file
git commit -s -m "Describe the change"
```

Ensure the `Signed-off-by:` trailer contains your name and email address and is the last line of the commit message, as expected by the project's sign-off checker. Sign off every commit, not just the final one.

## Submitting a pull request

1. Review your diff and check that all commits are signed off.
2. Push your branch to your fork:

   ```bash
   git push -u origin my-change
   ```

3. Open a pull request against `release-3.0` for SMF 3.0 changes.
4. Use a concise title prefixed with the target version, for example `[3.0] Fix incorrect topic pagination`.
5. Follow the [pull request template](.github/PULL_REQUEST_TEMPLATE/standard_pr.md). Explain the problem, the proposed solution, the tests actually performed and any limitations. Reference relevant issues, using closing keywords where appropriate.
6. Review CI results and respond to reviewer feedback. Keep subsequent changes focused on the same purpose.

If you use an AI-assisted development tool, follow the repository's [agent instructions](AGENTS.md). Review and understand the proposed changes, verify the results yourself and accurately describe what has and has not been tested. You remain responsible for your submission.

## Licensing

SMF is distributed under the [BSD 3-Clause License](LICENSE). Contributions to documentation are licensed under [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/), as described in the [README](README.md). Third-party materials may have separate licensing terms.

Thank you for helping improve Simple Machines Forum!
