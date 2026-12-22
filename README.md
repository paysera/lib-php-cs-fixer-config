# lib-php-cs-fixer-config [![CI](https://github.com/paysera/lib-php-cs-fixer-config/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/paysera/lib-php-cs-fixer-config/actions/workflows/ci.yml)
Library helps to fix PHP code to conform [Paysera PHP style guide](https://github.com/paysera/php-style-guide).

## Installation

### Prerequisite

* Add `Paysera\\PhpCsFixerConfig\\Composer\\PhpCsFixerConfigProvider::copyPhpCs` script to `post-install-cmd` and `post-update-cmd`
 or other `scripts` - just make sure this script is executed on `composer install`.

### Install and check
* `composer require --dev paysera/lib-php-cs-fixer-config`.
* Make sure `php-cs-fixer.php` file is in project directory.

No need to install php-cs-fixer itself as this library comes with binary version of the fixer.
This avoids requiring its dependencies inside your project, which could clash with existing ones.
Do not require `friendsofphp/php-cs-fixer` next to this library: `php-cs-fixer.php` includes `vendor/autoload.php`,
so `paysera-php-cs-fixer` would mix that copy's classes with its own, which can crash when the versions differ
(3.64.0 bundled next to 3.95 in `vendor` does).

To avoid duplication with php-cs-fixer library, it's named `paysera-php-cs-fixer`.

##### php-cs-fixer.php files
* `php-cs-fixer.php` - all Paysera recommended fixers.
* `php-cs-fixer-risky.php` - all risky fixers except recommendations (comment warnings).
* `php-cs-fixer-safe.php` - all non risky fixers.

### Migration mode

For new projects you can just use all the rules as usual.

For existing projects we recommend turning on the migration mode:
1. Add call to `enableMigrationMode([])` to `PayseraConventionsConfig` instance in your `php-cs-fixer.php` file.
2. Run `{your-bin-dir}/paysera-php-cs-fixer fix --config=php-cs-fixer.php --dry-run` - it will give error with initial rule configuration to pass into that method.
Just copy-and-paste it to your `php-cs-fixer.php` file.
3. Enable one of the rules, apply fixes in the project, review and test them.
4. Repeat with each new rule.

This allows to control which rules are enabled in the project thus letting manually tune the fixes already applied
in the repository and forced for the new code. Also, your commits will be more focused as each of them will include only
changes from a single fixer.

All rules are to be configured to allow easily spotting new rules in case they would be added (or removed) into the core.

### Running fixer with tests

For comments or suggestions for developers you should use default `php-cs-fixer.php` file with all the rules.

For automatic checks there might be some false-positives so `php-cs-fixer-risky.php` should be used in such cases.

To check only the files a pull request changes, run `paysera-php-cs-fixer fix --config=php-cs-fixer-risky.php --dry-run --stop-on-violation --using-cache=no --path-mode=intersection`
in your CI, followed by the list of changed files.

## Usage

Run in project directory by command: `{your-bin-dir}/paysera-php-cs-fixer fix --config=php-cs-fixer.php /path/to/code --verbose --dry-run --diff`

Always pass `--config` with one of the `php-cs-fixer*.php` files: php-cs-fixer finds only `.php-cs-fixer.php` and
`.php-cs-fixer.dist.php` by itself, and without a config it writes a default `.php-cs-fixer.dist.php` into the project
and exits successfully instead of checking the code.

If `/path/to/code` is not defined `php-cs-fixer` will run files from default `src` directory excluding `Test` folders.

`--verbose` - show the applied rules. When using the txt format it will also display progress notifications.

A combination of `--dry-run` and `--diff` will display a summary of proposed fixes, leaving your files unchanged.

`--format` option for the output format. Supported formats are `txt` (default one), `json`, `xml` and `junit`.

More information: [PHP CS Fixer](https://github.com/FriendsOfPHP/PHP-CS-Fixer)
