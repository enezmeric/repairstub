# Contributing

Bug reports and small, focused pull requests are welcome. For a larger change, open an issue first so that we can agree on it.

## Set up

```bash
composer setup
php artisan serve --port=8102
```

## Before a pull request

```bash
vendor/bin/pint
composer test
composer audit
```

- Add or update a test for any change in behaviour.
- Add interface texts to both `lang/en` and `lang/tr`. If you cannot write one of them, say so in the pull request.
- Keep the rules in [AGENTS.md](AGENTS.md); they apply to people too. In particular, no JavaScript and no personal data on the customer's page.
- Use made-up data in tests, issues and screenshots. Never include real customers, lock codes, tracking codes or your `.env`.
- Add a line to `CHANGELOG.md` when users will notice the change.

Security problems go through [SECURITY.md](SECURITY.md), not public issues.

By contributing you agree that your work is released under the [MIT license](LICENSE).
