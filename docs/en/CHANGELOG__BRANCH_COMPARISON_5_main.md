# Breaking changes: 5 -> main

Compared: `5` (77594d0) -> `main` (5ace48d), generated 2026-12-07.

## Summary

`main` targets Silverstripe 6 only. All build tasks are converted to the new `BuildTask` API (`execute()` with Symfony console input/output), and `CheckClassNames` no longer does anything.

## Breaking changes

### PHP

- **`CheckClassNames` removed its functionality**: `performMigration()` now just calls `die()` with a message telling you to install `sunnysideup/classname-fixer`. All its helper methods (`fixClassNames`, `findSuspiciousClassNames`, `fixFieldSize`, `bestClassName`, `findMatchingClassname`), its protected properties and the `other_fields_to_check` config are removed. Subclasses or config that rely on them will break. Migrate to `sunnysideup/classname-fixer`.
- **`CheckClassNames::performMigration()`** now has return type `never`. Subclass overrides must match.
- **Task entry point changed in all tasks**: `run($request)` is replaced by `protected function execute(InputInterface $input, PolyOutput $output): int`. This applies to `MigrateDataTaskBase`, `CleanUpSS4Files`, `DeleteAllObsoleteFieldsAndTables`, `FixMissingFiles`, `ImportSql`, `PublishAllPages`, `RepublishPublishedPages` and `ReviewInternalLinks`. Custom subclasses overriding or calling `run()` must be changed to `execute()` and return `Command::SUCCESS` or `Command::FAILURE`.
- **`$title` and `$description` signatures changed** in all tasks: `protected string $title` and `protected static string $description`. Subclasses declaring untyped or non-static versions will cause fatal errors.
- **`$segment` replaced by `$commandName`**: `CheckClassNames` (`check-class-names`) and `UpgradeOnlyCheckYMLClassNames` (`check-yml-class-names`) now use `protected static string $commandName`. Custom `$segment` values are no longer used.
- **`DeleteAllObsoleteFieldsAndTables::execute($sql)` renamed to `executeSql(string $sql): bool`**. The name `execute` is now the task entry point. Update subclasses or callers.
- **`ImportSql::isEnabled()`** now has return type `: bool`.
- **`PublishAllPages` behaviour changed**: the confirmation form, CSRF token check and `?confirm` handling are removed. It now runs only if `$this->allowed` is true, otherwise it prints "Not allowed to run this task." and fails. It previously also ran on CLI or with `confirm`. Call `setAllowed(true)` (check the setter name, unconfirmed) before running. It also now honours `onlyPublishedPages` and uses `isPublished()`.
- **`ReviewInternalLinks`**: request vars `ids`, `type` and `page` are now console options read via `$input->getOption()`. The new `getOptions()` declares them as `VALUE_NONE` flags, so passing values may not work (unconfirmed). Update any URLs or calls that pass them.
- **`ImageFixer`** is now in the namespace `Sunnysideup\MigrateData\Api` (previously global namespace). Update references to `\ImageFixer`.

### Configuration

- Task URL segments changed with `$segment` -> `$commandName` (see PHP). Any links or cron jobs using the old `dev/tasks/...` segments should be checked.
- Config for `CheckClassNames.other_fields_to_check` has no effect any more.

### Composer

- `silverstripe/recipe-core` is now `^6.0` (was `^4.0 || ^5.0`). Silverstripe 4 and 5 sites can no longer use this branch.
- `sunnysideup/flush` is now `dev-main` (was `5.x-dev`).
