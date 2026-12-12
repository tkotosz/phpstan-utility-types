# tkotosz/phpstan-utility-types

A PHPStan extension (`extension.neon`, `src/`): `Exclude`, `Extract`, `TemplateTypes` and
`IntersectionOf` for PHPDoc. At run time it needs PHPStan only. It follows the package skeleton
(`php-packages-project/php-package-skeleton`).

- Install: `composer install` (`composer.lock` is not committed: CI resolves the dependencies
  fresh, highest and lowest).
- Tests: `vendor/bin/phpunit`: each `assertType()` in `tests/data/`, and each error in
  `tests/misuse/` (the real `phpstan analyse` run on it, its `// error:` comments compared). Both
  folders are fixtures: PHPStan's own run leaves them out.
- Static analysis: `vendor/bin/phpstan analyse` (level max, `src/` and `tests/`; with the
  deprecation rules, the PHPUnit extension, the strict rules with `?:` allowed, and
  thecodingmachine/safe's rule: the tests call PHP's functions as their `Safe\` versions).
- Code style: `vendor/bin/phpcs` (PSR-12, and classes imported with `use`, root-namespace ones too),
  `vendor/bin/phpcbf` fixes what it reports; long lines are wrapped by hand.
- CI (`.github/workflows/ci.yml`): its job names are the required checks of the "CI must pass"
  ruleset; renaming a job or changing the matrix means updating the ruleset. Dependabot watches
  the GitHub Actions and, weekly, new major versions of the dependencies.
