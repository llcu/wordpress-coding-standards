# LLCU WordPress Coding Standards

The PHPCS standard for LLC University WordPress plugins and themes: [WordPress Coding Standards](https://github.com/WordPress/WordPress-Coding-Standards) (WPCS), with the house rules on top. Laravel apps use Pint and are out of scope.

Each plugin requires this package and references `LLCU` in its `phpcs.xml.dist`. The rules live here, once; a plugin keeps only its own settings.

## Install in a plugin

The repository is private, so Composer needs access to it: a GitHub token (`composer config --global github-oauth.github.com <token>`) on each machine, and a secret in CI.

```bash
composer config repositories.llcu-wpcs vcs https://github.com/llcu/wordpress-coding-standards
composer config allow-plugins.dealerdirect/phpcodesniffer-composer-installer true
composer require --dev llcu/wordpress-coding-standards:^1.0
cp vendor/llcu/wordpress-coding-standards/templates/phpcs.xml.dist .
```

The package brings PHPCS, WPCS, PHPCompatibilityWP and the Slevomat standard, so remove them from the plugin's `require-dev`.

In the copied `phpcs.xml.dist`, replace `llcu-plugin-slug`, `llcu_plugin_slug` and `LLCU\PluginSlug` with the plugin's text domain, prefix and namespace, and set `testVersion` and `minimum_wp_version` to the versions it supports.

Add the scripts to `composer.json`:

```json
"scripts": {
    "lint": "phpcs",
    "lint:fix": "phpcbf"
}
```

Migrating an existing plugin: run `composer lint:fix` first (it fixes indentation, arrays, `final`, early exits and hook callbacks), then fix what `composer lint` still reports.

## What the standard adds to WPCS

| Rule | Sniff |
|---|---|
| PSR-4 file names (`Verification.php`) | WPCS file-name checks off |
| Short arrays `[]` | `Generic.Arrays.DisallowLongArraySyntax` |
| Elvis operator `?:` allowed | `Universal.Operators.DisallowShortTernary` off |
| Guard clauses, no `else` | `SlevomatCodingStandard.ControlStructures.EarlyExit`, `LLCU.ControlStructures.DisallowElse` |
| One-level ternaries | `LLCU.Operators.DisallowNestedTernary` |
| Shallow, simple functions | `Generic.Metrics.NestingLevel` (3), `Generic.Metrics.CyclomaticComplexity` (10) |
| Blank line before and after control structures | `SlevomatCodingStandard.ControlStructures.BlockControlStructureSpacing` |
| `final` or `abstract` classes | `SlevomatCodingStandard.Classes.RequireAbstractOrFinal` |
| Constructor promotion | `SlevomatCodingStandard.Classes.RequireConstructorPropertyPromotion` |
| `static fn` closures | `SlevomatCodingStandard.Functions.StaticClosure`, `RequireArrowFunction` |
| `??` and `??=` | `SlevomatCodingStandard.ControlStructures.RequireNullCoalesce*` |
| Native types on parameters, returns, properties, constants | `SlevomatCodingStandard.TypeHints.*` |
| Three parameters at most, five in a constructor | `LLCU.Functions.MaxParameters` |
| No unused imports; imports in order | `SlevomatCodingStandard.Namespaces.UnusedUses`, `AlphabeticallySortedUses` |
| No `exec()`, `shell_exec()`, `proc_open()` and similar | `Generic.PHP.ForbiddenFunctions` |
| `phpcs:ignore Exact.Sniff -- Reason.` | `LLCU.Commenting.PhpcsIgnoreReason` |
| Hook callbacks as first-class callables | `LLCU.WP.HookCallback` |
| Explicit autoload in `add_option()` / `update_option()` | `LLCU.WP.OptionAutoload` |
| PHP and WordPress compatibility | `PHPCompatibilityWP` |

Indentation is WPCS's: tabs.

## Custom sniffs

- **`LLCU.ControlStructures.DisallowElse`**: reports every `else` and `elseif`. The alternative syntax (`else :`) in templates is allowed.
- **`LLCU.Operators.DisallowNestedTernary`**: reports a ternary that holds another one, in a branch, in its condition or in a `match` arm. A ternary inside a closure or arrow function belongs to that function. Chained Elvis operators (`$a ?: $b ?: $c`) are allowed.
- **`LLCU.Functions.MaxParameters`**: three parameters for functions, methods and closures, five for constructors (properties `max_parameters` and `max_constructor_parameters`). Methods with the `#[\Override]` attribute are skipped, because their parent sets the signature.
- **`LLCU.Commenting.PhpcsIgnoreReason`**: every `phpcs:ignore` and `phpcs:disable` names its sniffs and gives a reason after ` -- `. PHPCS silences a line that holds only an annotation, so the error shows on the next line of code. A bare annotation, with no sniff codes, also silences that line, so its error shows on line 1 (or on the annotation itself when it sits on line 1). Each message names the annotation's line.
- **`LLCU.WP.HookCallback`**: `add_action()` and `add_filter()` take a first-class callable or a closure, not a string or an array. `phpcbf` rewrites `'function_name'`, `[ $this, 'method' ]`, `[ $object, 'method' ]`, `[ self::class, 'method' ]`, `[ static::class, 'method' ]` and `[ __CLASS__, 'method' ]`. Each first-class callable creates a new closure, so `remove_action()` from another plugin cannot remove it.
- **`LLCU.WP.OptionAutoload`**: `add_option()` and `update_option()` pass the autoload flag.

## What stays out of PHPCS

The judgment rules (one responsibility per class, folders by feature, loading only where needed, using core before writing a helper) and the blank line around multi-line calls, arrays and closures stay in the `roel-code-style` skill and the `roel-style-reviewer` agent. Dead code, the real types and `#[\Override]` belong to PHPStan; modernizing code belongs to Rector.

## Working on this package

```bash
composer install
composer test    # PHPUnit: each sniff against its fixture, the fixer, and a full plugin in house style
composer lint    # the package lints its own sniffs with the LLCU standard
```

- A sniff lives in `LLCU/Sniffs/<Category>/<Name>Sniff.php` and is referenced in `LLCU/ruleset.xml`.
- Its fixture is `tests/Fixtures/<Name>.inc`. Mark each line that must report an error with `// error`; when that comment would change the line itself (an annotation), put `// error-below` on the line above. A fixer gets `<Name>.inc.fixed`.
- `tests/Fixtures/Plugin` is a small plugin in house style. The full standard must report nothing on it, so a new rule that contradicts another one fails the suite.

## Releasing

Tag a version (`v1.1.0`). Plugins pin the version in `composer.lock`, so a stricter rule reaches a plugin only when someone runs `composer update` there and fixes what it reports. A new or stricter rule is a minor version; removing a rule or changing the ruleset's name is a major one.
