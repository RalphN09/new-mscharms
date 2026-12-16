# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

MsCharms is an ecommerce app on Laravel 13 / PHP 8.3, running locally on WampServer (Windows). The storefront reads a MySQL catalog of categories, products and stock, and sells through a cash-on-delivery checkout inside Lebanon (see "Checkout"). There is no online payment.

## Commands

- `composer run dev`: runs `php artisan dev`, which starts `artisan serve` (http://localhost:8000), `queue:listen` and the Vite dev server together (see `php artisan dev:list`).
- `npm run build`: production asset build into `public/build/`.
- `composer test`: clears the config cache, then runs `php artisan test`. Single test: `php artisan test --compact --filter=test_name` or pass a file path.
- `vendor/bin/pint --format agent <paths>`: the project is not a git repository yet, so `pint --dirty` fails; pass the changed paths instead.
- `php artisan migrate`: runs against WAMP's MySQL (see below).

## Environment & data layer

- **Database:** MySQL 8.4 from WampServer on `127.0.0.1:3306`, database `mscharms`, user `root` with an empty password. The MySQL CLI lives at `C:\wamp64\bin\mysql\mysql8.4.7\bin\mysql.exe`; a second server listens on 3307 and is not used.
- **Database-backed drivers:** sessions, cache and the queue all use the `database` driver, so WAMP's MySQL must be running for logins, sessions, caching and jobs to work.
- **Tests use SQLite:** `phpunit.xml` overrides the connection to in-memory SQLite. MySQL-specific SQL or behaviour is not exercised by the test suite.

## Database conventions (catalog)

- **Scope:** the catalog is two tables: `categories` (hasMany) and `products` (belongsTo, with a `restrictOnDelete` foreign key). The bag and favourites live in the session; promotions are described under "Promotions". Orders come from checkout (see "Checkout"); online payments, reviews and product variants are out of scope unless asked.
- **Money:** store money as unsigned integers in **cents** (`price`, `compare_at_price`). Never use floats or decimals. Format only through `<x-storefront.price>`.
- **Stock:** `products.stock_quantity` is the single source of truth. Never store a status or badge column. Derive them instead:
  - `$product->stock_status` comes from `StockStatus::fromQuantity()`, with the threshold in `config('storefront.low_stock_threshold')`.
  - `$product->badge` follows Sold out, then Sale, then New.
- **Visibility:** an empty `published_at` means a draft. Storefront queries must go through `Product::published()`, and product pages return 404 for drafts.
- **Lookups:** slugs and SKUs are unique. Public URLs use route-model binding on slug (`{product:slug}`), never IDs.
- **JSON columns:** `images` (ordered Unsplash photo IDs, the first is the primary image), `details` (label → value) and `sizes` are cast to arrays. `sizes` is display-only, not variants and not tracked for stock.
- **Collections:** collections are editorial entries in `config/storefront.php`, not a table. `products.collection` stores the collection name.
- **Models:** follow `App\Models\Product`: the `#[Fillable]` attribute, a `casts()` method, `#[Scope]` for local scopes, and typed relationship return types.
- **Queries:** lazy loading throws outside production, so eager-load relations (e.g. `category`) before views use them. Tests run on in-memory SQLite, so keep SQL portable between MySQL and SQLite.
- **Schema changes:** add new migrations with `php artisan make:migration`. Don't edit catalog migrations that have already run on MySQL.
- **Data:**
  - `php artisan db:seed --class=CatalogSeeder` loads the sample catalog. It upserts by slug, so it's safe to re-run.
  - Tests use `RefreshDatabase` plus the `ProductFactory` states `soldOut()`, `lowStock()`, `onSale()`, `newArrival()`, `draft()` and `withSizes()`.

## Authentication (Fortify)

- **Views:** `config/fortify.php` has `views => true`; the login, register and forgot-password pages are Blade views registered in `FortifyServiceProvider`.
- **Wiring:** Fortify owns the routes and controllers. The app's logic lives in `app/Actions/Fortify/*`, bound in `App\Providers\FortifyServiceProvider::boot()`. All password rules come from the `PasswordValidationRules` trait. Login uses lowercased `email`, the `web` session guard and the Eloquent `users` provider. After login, users are redirected to `/`.
- **Enabled features:** registration, password reset, profile-information updates and password updates.
- **Disabled features:** two-factor auth and passkeys are commented out, and their migrations were deliberately not kept. To enable one: uncomment the feature, run `php artisan vendor:publish --tag=fortify-migrations`, then migrate, and add the matching trait/interface to `User`. The rate limiters for both are already defined in `FortifyServiceProvider`.

## Admin (`/admin`)

- **Roles:** `users.role` (`App\Enums\UserRole`: customer | admin | owner) is not mass-assignable. The first account ever registered becomes the owner, the "main admin" (`CreateNewUser`, under a cache lock); later accounts are customers. `User::isAdmin()` is true for admin and owner; `User::isOwner()`. Only the owner manages admins at `/admin/team` (Gate `manage-admins`: promote by email, edit, demote, delete, hand over the owner role via `TransferOwnership`; never their own account). Recovery from the terminal: `php artisan app:make-owner {email}`.
- **Every layer checks the `admin` Gate** (AppServiceProvider, nullable user): the route group uses `can:admin` and deliberately no `auth` (guests and customers both get 403), admin Form Requests authorize with `Gate::allows('admin')`, and each `App\Actions\Admin\*` action calls `Gate::authorize('admin')`. Keep all three for new admin features; `AdminAccessTest` walks every `admin.*` route.
- **Never link `/admin` from the storefront.** The admin signs in on the normal `/login`.
- **Scope (v1):** products (create/edit, hide instead of delete), stock, categories (CRUD + order), promotions (create/edit, pause, delete only while unused), orders (confirm, out for delivery, delivered, cancel), delivery fees per governorate. Admin routes bind by id.
- **Photos:** `App\Support\ImageUploader` stores uploads on the `public` disk as WebP (`uploads/...`, max 2000px; needs `php artisan storage:link`). `images`/`image` columns hold either Unsplash IDs or these paths; `<x-storefront.image>` handles both.
- **Orders:** `orders` + `order_items` (money in cents, item snapshots; `total = subtotal − discount + delivery_fee + gift_wrap_fee`). Status is derived from `placed_at`/`confirmed_at`/`shipped_at`/`delivered_at`/`cancelled_at` (`Order::status()`, `inStatus` scope); `paid_at` is set on delivery (cash collected). Only `App\Actions\Admin\UpdateOrderStatus` moves an order, one step at a time (`OrderStatus::canMoveTo()`); cancelling restocks.
- **Seeding:** `CatalogSeeder` leaves stock, photos and category pictures of existing rows alone, so admin edits survive a re-seed.

## Checkout (cash on delivery, Lebanon only)

- **Flow:** bag (`App\Support\Bag`, shared by `CartController` and checkout) → `/checkout` (guests allowed; signed-in customers get their last order's address) → `App\Actions\PlaceOrder` → `/checkout/orders/{reference}` (only for orders placed in this session, or by their owner). An `OrderPlaced` mail is queued when the shopper gives an email.
- **PlaceOrder** runs in one transaction: lock products, re-check stock, re-price, `PromotionCalculator::bestFor()`, fee from the governorate's `DeliveryZone`, create order + items, decrement stock, `redeem()`, then clear the bag. It refuses a phone with `PlaceOrder::MAX_UNCONFIRMED_PER_PHONE` unconfirmed orders.
- **Locations:** `App\Enums\Governorate` (9, incl. Keserwan-Jbeil) and `config/lebanon.php` (governorate → district → curated cities; Beirut by neighbourhood). The city is a listed one or `CheckoutRequest::OTHER_CITY` with free text (district null). Orders store the names as text. No postal code.
- **Phones:** `App\Rules\LebaneseMobile` accepts mobiles only (03, 70, 71, 76, 78, 79, 81), stores `+961…`, shows `+961 70 123 456`.
- **Gift wrapping:** chosen per bag line (`gift_wrap`, optional `gift_note` up to `GiftWrapping::NOTE_MAX_LENGTH`) via `cart.items.gift.update`, charged per wrapped piece and never discounted (`Bag::giftWrapFee()`). Snapshotted on `order_items.gift_wrap/gift_note` and `orders.gift_wrap_fee`. Offer and price live in the `settings` table, read through `App\Support\GiftWrapping` and edited on `/admin/delivery`.
- **Delivery fees:** `delivery_zones`, one row per governorate created by its migration (no factory; tests update those rows), edited at `/admin/delivery`: fee, free-from amount (after discount), estimate, on/off.

## Home page, pop-up & banner (admin-editable)

- **Home page:** `/admin/home` edits every section's photos, words and buttons, shows/hides sections and reorders them (the hero stays first). Content lives in `settings` (`home_page` JSON) behind `App\Support\HomePage`, whose `SECTIONS` schema drives the form, validation and storage and whose `DEFAULTS` are the designed page (nothing saved = original look). Sections are partials in `resources/views/home/sections/`. Restoring deletes the uploaded photos.
- **Site pop-up and banner:** `/admin/site-message` edits the strip above the header (`App\Support\AnnouncementBar`) and the pop-up (`App\Support\SiteMessage`, `<x-storefront.site-message>`). Frequency is applied in `resources/js/app.js` (`once` = localStorage per `version`, `session` = sessionStorage, `always`). `version` goes up when the message changes. The welcome code beats the pop-up, and the pop-up beats promotion pop-ups on that page load.
- **Links** typed by the admin go through `App\Rules\SafeLink` (site path, `#anchor` or http(s) only) and are output with `SafeLink::href()`.

## Promotions

- **Admin screens:** `/admin/promotions` (`Admin\PromotionController`, `PromotionRequest`, `SavePromotion` / `SetPromotionActive` / `DeletePromotion`). The trigger is fixed once created (a welcome offer turned public would make its personal codes unlimited); only one welcome offer may be switched on (`WelcomeOffer::switchedOnOtherThan()`); a promotion with redemptions can only be paused. Demo data still comes from `php artisan db:seed --class=PromotionSeeder` (upserts by name).
- **Promotions** (`promotions` table): trigger `code | automatic | welcome`, `percentage | fixed` (fixed in cents), scope `order | products | categories` (pivots), display `checkout | popup`, plus minimum spend, sale-item exclusion, limits and a schedule. Status is derived (`Promotion::status()`), never stored.
- **One discount engine:** `App\Support\Promotions\PromotionCalculator` is the only place discounts are worked out (bag, product-page hints, pop-up). One discount per bag: the larger of the entered code and the best automatic offer. Checkout (`PlaceOrder`) calls `redeem()` to record uses; limits count `promotion_redemptions`, while `times_applied` only counts bags.
- **Welcome codes:** the `IssueWelcomeCode` listener on `Login` gives each new account a personal `user_promotion_codes` row from the single live welcome promotion.

## Frontend

- Blade views + Vite 8 + Tailwind CSS 4 (CSS-first: there is no `tailwind.config.js`). Vite bundles the fonts locally via `laravel-vite-plugin/fonts`: Instrument Sans for UI and body text, Cormorant Garamond for display titles only.
- **Design system:** `resources/css/app.css` is only an entry file. It imports `resources/css/design/`:
  - `tokens.css`: the `@theme` colors, type scale, containers, radii and shadows.
  - `base.css`: element defaults.
  - `components.css`: `.btn*`, `.field*`, `.product-card*`, `.product-grid`, `.price`, `.badge`, `.breadcrumb` and `.dropdown-panel`.
  - `utilities.css`: `@utility` primitives such as `container-page`, `section-y`, `nav-link` and `link`.
- **Use tokens, not literals:** use token classes such as `bg-primary`, `text-muted`, `border-line` and `rounded-control` rather than hex values or Tailwind's default palette. Components live in `@layer components`, so utilities in markup override them. `@utility` primitives are only emitted once a template uses them.
- **Storefront views:** pages use the `<x-layouts.storefront>` layout. Shared pieces live in `resources/views/components/storefront/`:
  - `image`: builds responsive Unsplash URLs from a photo ID.
  - `header` (sticky, with a mobile drawer driven by `data-menu*` attributes in `resources/js/app.js`).
  - `footer`, `section-heading` and `product-card`.
  - Icons come from `<x-icon name="…">`.
- Storefront views receive Eloquent models, not arrays. Collection, category, cart and account links are `#` placeholders for now.
- `public/hot` makes `@vite` load from the dev server. If assets 404 after stopping `composer run dev`, a stale `public/hot` is the cause.

## Laravel Boost

The `<laravel-boost-guidelines>` block below is generated by Laravel Boost and is overwritten by `php artisan boost:update`, so keep project-specific notes outside it. `AGENTS.md` still contains Boost's pre-install bootstrap text, because Boost was only configured for Claude Code; ignore it.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
