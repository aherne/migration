# Lucinda Migrations

Lucinda Migrations coordinates ordered, reversible application scripts and
records their outcomes through an application-supplied cache.

Its goals are to:

- separate migration execution from the storage of migration history;
- run new or previously failed scripts in filename order;
- expose each script's result without assuming a database or transaction model.

## Basic input and output

![A migration folder and history cache enter Wrapper; ordered scripts update
application state and produce recorded results.](docs/diagrams/readme-flow.svg)

`Wrapper` receives an existing script folder and a `Cache` implementation.
Scripts own changes to application state. The cache owns the class-to-status
ledger. `ConsoleExecutor` provides a CLI interface around the same workflow.

## Installation

```sh
composer require lucinda/migrations
```

Requires PHP 8.1 or newer. The CLI interface uses `lucinda/console`.

## Scripts

A script file declares a class whose short name matches its filename.
The class implements `Lucinda\Migration\Script` and is constructed without
arguments. Namespaces are supported; existing global scripts continue to work.
Keep scripts in a dedicated folder.

```php
<?php

namespace App\Migrations;

final class Version202612120001 implements \Lucinda\Migration\Script
{
    public function up(): void
    {
        // Apply this version's application-specific change.
    }

    public function down(): void
    {
        // Reverse the change when a reversal is supported.
    }
}
```

`ScriptLoader` resolves the matching declaration from that file. Commands,
`Result::getClassName()` and cache entries keep using the filename stem,
so existing migration history does not change. The bundled
[template](src/Templates/TemplateScript.php) is namespaced.

The library loads PHP files in lexical filename order. Use sortable names. A
script owns its dependencies, explicit transactions and compensation. The runner
does not begin a transaction or automatically invoke `down()` when `up()` fails.
Database-specific DDL may not be transactional.

## History cache

Implement [Cache](src/Cache.php) using the application's persistence boundary:

| Method | Contract |
| --- | --- |
| `exists(): bool` | Whether the ledger exists |
| `create(): void` | Initialize the ledger explicitly |
| `read(): array` | `array<string, Status>` keyed by script class |
| `add(string $className, Status $status): void` | Record an outcome |
| `remove(string $className): void` | Remove a completed entry after reversal |

`Status` is an enum, not an integer argument. Its cases are `PENDING`, `PASSED`
and `FAILED`. The automatic migration selection treats an absent ledger entry as
pending and retries entries marked `FAILED`. A stored `PENDING` entry is not
selected by the current runner.

The skeleton supplies SQL and NoSQL implementations under
`Lucinda\Project\DAO\MigrationCache`. They receive executors explicitly. Schema
installation belongs to application setup, not to DAO constructors.

## Programmatic execution

The following example assumes `$cache` is your configured `Cache` instance:

```php
use Lucinda\Migration\Wrapper;

if (!$cache->exists()) {
    $cache->create();
}
$migrations = new Wrapper(__DIR__ . '/migrations', $cache);
$results = $migrations->migrate();

foreach ($results as $result) {
    $status = $result->getStatus();
    $failure = $result->getThrowable();
}
```

| Operation | Behavior |
| --- | --- |
| `migrate()` | Run absent or failed scripts, stopping at the first failure |
| `up($className)` | Run an absent or failed script explicitly |
| `down($className)` | Reverse a previously passed script |
| `generate()` | Create a timestamp-named script file |

Inspect [Result](src/Result.php) for its class, status and failure accessors. A
successful `up()` records `PASSED`; a thrown script error records `FAILED`. A
successful `down()` removes the ledger entry. A failed `down()` leaves it in
place and returns a failed result. Cache failures propagate.

`generate()` creates a file exclusively. Construct a new `Wrapper` before
running a newly generated script: an existing wrapper retains its discovered
script list.

## Console execution

```php
<?php

require __DIR__ . '/vendor/autoload.php';

$executor = new Lucinda\Migration\ConsoleExecutor(
    __DIR__ . '/migrations',
    $cache
);
$executor->execute($argv[1] ?? 'migrate', $argv[2] ?? '');
```

`ConsoleExecutor` initializes the cache if it is absent. Supported operations
are `generate`, `migrate`, `up` and `down`; the last two take a class name.
Console failures are printed and terminate with exit code 1.

## Exceptions

`Lucinda\Migration\Exceptions\Exception` represents invalid folders, script
definitions, operations or lifecycle requests. Script failures are attached to
`Result` objects. Storage failures retain the cache implementation's exception
type.

## Development

```sh
composer install
php test.php
```

Test classes mirror `src/` in `tests/`. Documented mocks and utilities use
`Test\Lucinda\Migration\Support` in `tests_support/`. Runner configuration and
static fixtures live in `tests_config/`.

## License

MIT.
