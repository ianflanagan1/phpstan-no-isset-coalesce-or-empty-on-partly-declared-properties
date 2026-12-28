# phpstan-no-isset-coalesce-or-empty-on-partly-declared-properties

A PHPStan rule that reports `??`, `isset()` and `empty()` on a property that only some of the types its object may have declare.

PHP takes a property the object lacks as a missing value inside these constructs, with no warning, so `$result->value ?? 'none'` on a `Success|Failure` gives `'none'` for every `Failure`, and nothing in the code says a failure was possible. PHPStan reports a property that none of the types has, and says nothing where only some have it.

## Installation

```sh
composer require --dev ianflanagan1/phpstan-no-isset-coalesce-or-empty-on-partly-declared-properties
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) the rule is enabled automatically. Otherwise, include it in your `phpstan.neon`:

```neon
includes:
    - vendor/ianflanagan1/phpstan-no-isset-coalesce-or-empty-on-partly-declared-properties/rules.neon
```

Requires PHP 8.3+ and PHPStan 2.4+.

## What it reports

One error for each property read, on its own line:

```php
/** @param Success<string>|Failure<KeyError> $result */
function describe(Success|Failure $result): string
{
    return $result->value ?? 'none';
}
```

> `$result->value` is read under `??`, but `App\Failure` declares no `$value`, so a value of that type passes for a missing one without being handled.
> 💡 Test `$result instanceof \App\Success` first, read `$value` only where it holds, and say what happens where it does not.

The fix keeps the fallback and makes the other type visible:

```php
return $result instanceof Success ? $result->value : 'none';
```

It reports a read:

- under `??` (the left side), `isset()` (each argument) or `empty()`;
- by `->` or `?->`, on any expression, a call included: for `Key::of($x)->value ?? 'none'` the tip says to assign the call to a variable first;
- anywhere in a longer read, since PHP lets each step be missing: `$result->address->city ?? 'none'` and `isset($result->labels['en'])`;
- on an interface, or a class that isn't `final`, that doesn't declare the property though a type below it may.

## What it allows

- A property every type declares, such as a nullable one: `$order->note ?? ''`. `null` is no type here, so `$maybeOrder->note ?? ''` is allowed on an `?Order`.
- A read where `instanceof` has already ruled out the types that lack the property.
- `??` on anything but a property: a variable, or an array's key.
- An object whose properties no declaration lists: `stdClass`, `object`, an object shape, and a class with `#[AllowDynamicProperties]` or `__get()`.
- What PHPStan reports itself: a property none of the types has, and `??=` on one that some of them lack.

A property named by an expression (`$result->{$name}`) and a static property aren't checked.

Identifier: `property.undeclaredHidden`.

## Development

The tools come from [devbox](https://www.jetify.com/devbox) and the tasks from [Task](https://taskfile.dev):

```sh
devbox run -- task setup   # once after cloning: install the Composer dependencies and turn on the git pre-commit hook
devbox run -- task check   # PHP-CS-Fixer, PHPStan and PHPUnit, failing on any problem
```

Before each commit the hook runs `task pre-commit`, which formats with PHP-CS-Fixer, then runs PHPStan and PHPUnit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked.

To run parallel Claude Code sessions, each in its own worktree, start each with `task agent:start` from the repository root. That needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`; the other tasks work without it.

The test in `tests/` is built on PHPStan's `RuleTestCase`, with fixture files in `tests/data/`. The fixtures break the rule on purpose, so PHPStan and PHP-CS-Fixer skip them.

## License

MIT
