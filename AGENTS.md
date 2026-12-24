# Guide for AI coding agents

RepairStub tracks repair jobs: Laravel 13, SQLite, Blade, plain CSS. No JavaScript and no front-end build.

## Commands

```bash
composer setup                      # install, .env, database, demo shop
php artisan serve --port=8102       # panel at /admin/login (local trial: admin, password printed by composer setup)
composer test                       # all tests
php artisan test --filter=Tracking  # some of them
vendor/bin/pint                     # format (pint --test only checks)
composer audit
php artisan app:install --no-demo   # install without demo content
php artisan app:admin               # create an owner or reset a password
```

## Map

| Path | What is there |
|---|---|
| `app/Repairs/` | Business rules: opening a job, status changes, price questions, tracking codes, photos, search, messages |
| `app/Models/` | Eloquent models |
| `app/Http/Controllers/` | `TrackController` (customer pages), `Admin/` (panel) |
| `app/Http/Middleware/` | Roles, language, security headers, public-page headers |
| `app/Admin/` | Form fields of settings and statuses |
| `app/Support/` | Money, phone numbers, settings, text folding, demo |
| `routes/web.php` | All addresses |
| `resources/views/` | `public/`, `admin/`, `components/`, `errors/` |
| `public/css/` | `base.css` (design), `panel.css`, `public.css`, `receipt*.css` |
| `lang/en/`, `lang/tr/` | Interface texts |
| `database/` | Migrations, `statuses.php` (default statuses), `demo.php` |
| `config/shop.php` | Languages, currencies, photo and rate limits |
| `tests/` | PHPUnit; see `tests/TestCase.php` for helpers |

## Rules that must not break

- **Business rules live in `app/Repairs/`.** Open jobs with `OpenRepair`, change status with `ChangeStatus`, ask and answer prices with `AskPrice` and `AnswerPrice`. Never set `status_id` or `price_answer` by hand. Controllers stay thin.
- **Code follows the stage, not the status.** Stages are fixed (`app/Repairs/Stage.php`); statuses are the owner's. Every stage keeps at least one active status.
- **`price_revision`** goes up whenever the price changes, and an answer counts only for the revision the customer saw. It is recorded with one conditional update. Keep the two-step confirmation.
- **The price is written only by `SetPrice`** (`AskPrice` uses it). It reads the stored row inside its transaction; never decide on the copy loaded earlier. The model refuses any other write. A change to parts or labour goes through `SetPrice::linesChanged`.
- **Money is a whole number of cents** (kuruş). No floats. Use `App\Support\Money`. A job keeps its own currency: show its amounts with `$repair->money()`, and history amounts with the currency stored in the event.
- **Photos are private.** Always re-encode through `PhotoStore`, store on the `private` disk, serve only through the signed-in route. Deleting a record deletes its files.
- **Lock codes** are encrypted, never printed, never sent back into a form or flashed to the session, and cleared when a job closes.
- **The customer's page holds no personal data**: no name, phone, email, serial, lock code, internal note, photo or technician. New public history events must follow this.
- **Tracking codes** are looked up only through the guarded path in `TrackController`, so that misses are counted. One message for every code that does not work.
- **CSP, no JavaScript.** No `<script>`, no inline `style` or event attributes, no external fonts or assets. Shop colours come from `/brand.css`.
- **Paper colours carry meaning** and are used for nothing else: white `--paper` is an ordinary sheet, yellow `--canary` waits for the customer's answer, pink `--pink` is past the promised day. Red `--red` is for job numbers and errors.
- **Both languages have the same keys and placeholders.** `TranslationTest` checks it.

## Recipes

### A new setting
1. Add a `Field` to the right group in `app/Admin/SettingGroups.php`.
2. Add its label under `settings` (and, if useful, `settings_hints`) in `lang/en/admin.php` and `lang/tr/admin.php`. A new group also needs `setting_groups`.
3. Read it with `setting('name')` and add a test in `tests/Feature/SettingsTest.php`.

### A new status stage
A stage is a change to how the app behaves. For a new label, the owner adds a status instead.

1. Add the case to `app/Repairs/Stage.php` (and to `closed()` if the job ends there).
2. Add it to `stages` in `lang/*/admin.php` and `lang/*/public.php`.
3. Add a default status to `database/statuses.php`. It only seeds an empty table, so write a migration that adds one for existing shops.
4. Check what lists stages: `TrackController::steps()`, the board columns in `public/css/panel.css`, and for a closing stage `Repair::scopeOpen()`, `Search` and `Admin\RepairController::index()`.
5. Add a demo job in `database/demo.php` (`InstallTest` expects every stage).

### A new language
1. `config/shop.php` `locales`; `lang/xx/` with `admin.php`, `public.php`, `auth.php`, `validation.php`.
2. A `language_xx` label under `settings` in every `admin.php`.
3. Texts in `database/statuses.php` and, if wanted, `database/demo.php`.
4. Check number and date formats in `app/Support/Money.php`, and add the code to the lists in `tests/Feature/TranslationTest.php`.

### A new screen
1. Route in `routes/web.php`, inside the `auth` + `admin` group (and `owner` if only owners may use it).
2. Controller in `app/Http/Controllers/Admin/`, view in `resources/views/admin/` using `<x-admin-layout>`.
3. Texts in both languages; link it from `resources/views/admin/menu.blade.php` or the layout.
4. Feature test, including who is refused.

## Before you call it done

- `composer test`, `vendor/bin/pint --test` and `composer audit` pass.
- A change in rules has a test.
- Changed screens were looked at on a narrow (phone) and a wide window, in both languages.
- Docs and `CHANGELOG.md` say what the code now does.
- No real customer data, secrets or local paths in the change.
