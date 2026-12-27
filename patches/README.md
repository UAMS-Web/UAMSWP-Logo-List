# Temporary development dependency repairs

Tracked by [UAMS-Web/UAMSWP-Logo-List#82](https://github.com/UAMS-Web/UAMSWP-Logo-List/issues/82).
Retirement is tracked by [UAMS-Web/UAMSWP-Logo-List#85](https://github.com/UAMS-Web/UAMSWP-Logo-List/issues/85).

These patches change development dependencies only. Their versions remain locked.
Registration lives in root-only `patches.json`, not `extra.patches`, so installing
this plugin as another project's dependency does not export these repairs.
`patches.lock.json` pins the patch contents by SHA-256. GitHub downloads exclude
all tooling and patches through the existing `.gitattributes` keep-list.

## Patchwork directory delegation

Patchwork 2.2.6 ships the upstream fix for delegated directory operations
(antecedent/patchwork#233 and #235): a directory opened through another file
stream wrapper retains that wrapper object for subsequent reads and closes. No
patch is applied to Patchwork any more, and `patches.json` registers none for it.

The development dependency
[`uams-web/patches-antecedent-patchwork`](https://github.com/UAMS-Web/patches-antecedent-patchwork),
resolved from Packagist, now carries no patch and only pins `antecedent/patchwork`
to `2.2.6`. Removing the package from `require-dev` is a separate change.

## Isolated mutation processes and missing test reports

The repairs to Pest Mutate 5.0.2 come from the development dependency
[`uams-web/patches-pest-plugin-mutate`](https://github.com/UAMS-Web/patches-pest-plugin-mutate),
resolved from Packagist. The package applies
its patches as an ordered set (a later patch is cut against the output of the
earlier ones), so `patches.json` registers every one of them at
`vendor/uams-web/patches-pest-plugin-mutate/patches/`, in the package's order. The
package's [`README.md`](https://github.com/UAMS-Web/patches-pest-plugin-mutate/blob/main/README.md)
lists its patches. A change arrives through a version bump, then
`composer patches-relock` and `composer patches-repatch`. The repair this repository
added is two of the package's patches since its 1.6.0, described below:
`pest-plugin-mutate-isolated-process-activation.patch` and
`pest-plugin-mutate-no-test-check.patch`. The rest are the package's other repairs.

`pest-plugin-mutate-isolated-process-activation.patch` repairs Pest Mutate 5.0.2. Activate mutation
source replacement through a package-owned Composer autoload file, which runs in
both Pest and PHPUnit's isolated children. The Pest-kernel boot starts it only where that
file is not loaded, so it starts once. The root `autoload-dev.files` entry is necessary because modifying a
dependency's manifest does not change the autoload metadata already in our lock.
Do not substitute an edit to `vendor/composer/installed.json`.

With `pest-plugin-mutate-no-test-check.patch`, each mutant gets a unique temporary JUnit
report. A child that leaves an absent, invalid or empty report is scored untested, unless its
output, exit status or events log shows that the mutant itself ended the test: a failed test,
a fatal error in the mutated file, a time or memory limit, a stack overflow, or the code's own
exit while a test was running. A child that exits 0 without a report is always untested. The
run goes on and prints the start of an untested child's output.
Normal completion, timeout and abandoned mutant objects remove the report.
This check does not distinguish
every possible infrastructure error from a test error inside a reported testcase;
inspect error diagnostics during preflight before accepting mutation results.

## Verification and retirement

`composer test:unit` includes guards for the patched dependency installation.
The mutation preflight must also prove that original source passes, a deliberate
mutant fails the expected assertion in an isolated child, and a child that fails
before reporting tests is scored untested rather than increasing the killed count. A zero
mutation count is not a passing preflight.

Retire each repair only when an installable upstream version provides equivalent
behavior and the same positive and negative controls pass without its patch.
Remove the patch registration before updating its package, then:

- Remove the corresponding `.patch` file (for Patchwork and Pest Mutate, the package instead) and
  installation guards.
- Remove `tests/Unit/MutationCompatibilityTest.php` and its four
  `tests/Fixtures/MutationProbe*.php` / `MutationReportProcess.php` fixtures
  when neither repair needs them. Keep the shared isolated-test autoloader
  constant in `tests/bootstrap.php` for other isolated tests.
- Remove the root `autoload-dev.files` entry when Pest Mutate supplies its own
  early autoload bootstrap.
- Regenerate `patches.lock.json`; refresh `composer.lock` if the manifest changes.
- If no patches remain, remove Composer Patches and its unused dependencies,
  its `allow-plugins` entry, `patches.json` and `patches.lock.json`.
- Cold-install, run the ordinary suites and mutation preflight, and verify the
  runtime download still excludes development files.
- Remove this narrative when both repairs retire.
