# Laravel + Filament cheat sheet

For Gee&Gee: **Laravel 13.36 · Filament 5.10 · PHP 8.5**. Checked against installed Artisan help on October 22, 2026.

Run commands from the project root (the folder containing `artisan`). Example names such as `Product` are placeholders: replace them with your feature name. Generator commands below scaffold files; you still implement the fields and behavior.

## 1. Which thing do I need?

| I want to… | Use | Where it lives |
| --- | --- | --- |
| Add/change database columns | Migration | `database/migrations/` |
| Read/write records, define relationships and casts | Eloquent model | `app/Models/` |
| Build an admin CRUD screen | Filament resource | `app/Filament/Resources/` |
| Change create/edit inputs and validation | Resource form schema | `Resources/{Plural}/Schemas/` |
| Change list columns, filters and row actions | Resource table | `Resources/{Plural}/Tables/` |
| Customize create/edit/list behavior | Resource page | `Resources/{Plural}/Pages/` |
| Manage a record’s related records | Relation manager | `Resources/{Plural}/RelationManagers/` |
| Add a custom admin screen | Filament page | `app/Filament/Pages/` |
| Show dashboard totals/charts | Filament widget | `app/Filament/Widgets/` |
| Control who may view/create/update/delete | Policy | `app/Policies/` |
| Build a regular web/API endpoint | Controller + route | `app/Http/Controllers/`, `routes/` |
| Format a JSON API response | Laravel API resource | `app/Http/Resources/` |
| Perform background work | Job | `app/Jobs/` |
| Generate fake test records | Factory | `database/factories/` |
| Populate initial/demo data | Seeder | `database/seeders/` |

**Watch the word “resource”:** `make:filament-resource` creates admin UI; `make:resource` creates a JSON transformer; `make:controller --resource` creates CRUD controller methods. They serve different purposes.

## 2. The recipe: add a new CRUD feature

Example: add products. Run each stage after completing the edits described below it.

```bash
php artisan make:model Product --migration --factory --seed --no-interaction
```

1. Edit the new migration: define the database columns and constraints.
2. Edit `app/Models/Product.php`: configure mass assignment, casts and relationships following neighboring models.
3. Fill in `ProductFactory` and `ProductSeeder` if needed. Generating them does not populate the database.

```bash
php artisan migrate --no-interaction
php artisan make:filament-resource Product --generate --view --panel=admin --no-interaction
```

4. Review the generated form and table. `--generate` reads the **existing database columns**, so migrate first.
5. Adjust labels, validation, searchable columns, filters and actions.
6. Add a policy if access rules are needed; implement its methods before checking the UI.

```bash
php artisan make:policy ProductPolicy --model=Product --no-interaction
```

7. Verify create, edit, list and permissions. Add relevant feature coverage.

**Order to remember:** migration → model → migrate → resource → form/table → permissions → verify.

## 3. Filament resource commands

These are alternatives. Choose the one matching your situation; do not run all of them for the same resource.

```bash
# Existing model: blank form/table scaffolding
php artisan make:filament-resource Product --panel=admin --no-interaction

# Existing migrated table: infer form and table from its columns
php artisan make:filament-resource Product --generate --panel=admin --no-interaction

# Include a read-only View page
php artisan make:filament-resource Product --view --panel=admin --no-interaction

# Simple CRUD: one list page, with create/edit in modals
php artisan make:filament-resource Tag --simple --panel=admin --no-interaction

# Scaffold a new model, migration and factory alongside the UI
php artisan make:filament-resource Product --model --migration --factory --panel=admin --no-interaction

# Add resource support for viewing/restoring/force-deleting trashed records
php artisan make:filament-resource Product --soft-deletes --panel=admin --no-interaction
```

| Flag | When to use it |
| --- | --- |
| `--generate` | Table already exists; use its columns as a starting point |
| `--view` | Users need a separate read-only details page |
| `--simple` | Small lookup entities that work well in modals |
| `--model --migration --factory` | New entity; scaffold backend files too |
| `--soft-deletes` | Model uses `SoftDeletes` and table has `deleted_at` |
| `--panel=admin` | Explicitly target Gee&Gee’s admin panel |
| `--record-title-attribute=name` | Identify records by a human-readable attribute |
| `--embed-schemas --embed-table` | Keep definitions in the resource; Gee&Gee currently uses separate files |
| `--force` | Overwrite generated files; review existing work first |

The soft-delete resource option does not replace adding the model trait and database column. Generated fields also need review; inference cannot decide your business rules.

## 4. Where to edit a resource

Typical Filament 5 structure:

```text
app/Filament/Resources/Products/
├── ProductResource.php
├── Pages/
│   ├── CreateProduct.php
│   ├── EditProduct.php
│   ├── ListProducts.php
│   └── ViewProduct.php          # with --view
├── Schemas/
│   ├── ProductForm.php
│   └── ProductInfolist.php      # with --view
└── Tables/
    └── ProductsTable.php
```

| Change | Edit |
| --- | --- |
| Form fields, required inputs, sections, validation | `Schemas/ProductForm.php` |
| Read-only details layout | `Schemas/ProductInfolist.php` |
| Columns, search, sorting, filters, record/bulk actions | `Tables/ProductsTable.php` |
| Navigation icon/group/label, model binding, registered pages and relations | `ProductResource.php` |
| List header actions | `Pages/ListProducts.php` |
| Create lifecycle hooks | `Pages/CreateProduct.php` |
| Edit lifecycle hooks | `Pages/EditProduct.php` |
| SQL columns/indexes/foreign keys | A migration |
| Relationships/casts/mass assignment | `app/Models/Product.php` |
| Panel name, discovery paths, authentication, theme colors | `app/Providers/Filament/AdminPanelProvider.php` |

**Existing examples in Gee&Gee:** `app/Filament/Resources/Items/` and `app/Filament/Resources/Purchases/`. Start with these when copying a pattern. Filament 5 uses `Filament\Schemas\Schema`; older tutorials may show different signatures and directories.

## 5. Relationships: which UI should I use?

| Situation | Usually use |
| --- | --- |
| Choose one parent, e.g. purchase belongs to item | Relationship select in the purchase form |
| Manage many children, e.g. item has many images | Relation manager on the item’s edit/view page |
| Small child collection edited with its parent | Relationship repeater in the parent form |
| Attach existing many-to-many records | Relation manager with attach/detach actions |

Define the Eloquent relationship on the model first. The relationship argument is the **method name**, not a table name.

```bash
# Example: Product has a reviews() relationship; Review has a title column
php artisan make:filament-relation-manager Products/ProductResource reviews title --panel=admin --no-interaction

# Many-to-many: attach existing tags through Product::tags()
php artisan make:filament-relation-manager Products/ProductResource tags name --attach --panel=admin --no-interaction
```

Register the generated class in the parent resource’s `getRelations()` array. Relation managers appear on Edit/View pages; a `--simple` resource has neither of these pages. For an existing example, check `Items/RelationManagers/ImagesRelationManager.php` and its registration in `ItemResource.php`.

## 6. Other Filament generators

```bash
# Custom screen, not tied to CRUD for one model
php artisan make:filament-page Reports --panel=admin --no-interaction

# Dashboard statistics cards
php artisan make:filament-widget SalesOverview --stats-overview --panel=admin --no-interaction

# Dashboard chart (interactive generator can ask for chart type)
php artisan make:filament-widget SalesChart --chart --panel=admin

# Dashboard table
php artisan make:filament-widget LatestPurchases --table --panel=admin --no-interaction

# Create a login user (interactive: enter credentials when prompted)
php artisan make:filament-user
```

Pages typically generate a PHP class plus a Blade view under `resources/views/filament/pages/`. Widget files go under `app/Filament/Widgets/`; view generation depends on widget type. Check discovery/registration when a page or widget does not appear. A user account still needs the appropriate panel access rules outside local development.

## 7. Everyday Laravel generators

| Command | When / output |
| --- | --- |
| `php artisan make:model Product -mfs` | Model + migration + factory + seeder |
| `php artisan make:migration add_sku_to_products_table --table=products` | Change an existing table; edit the generated migration |
| `php artisan make:controller ProductController --resource --model=Product` | Web CRUD controller; add routes separately |
| `php artisan make:controller Api/ProductController --api --model=Product` | API CRUD controller without HTML create/edit methods |
| `php artisan make:request StoreProductRequest` | HTTP validation/authorization class |
| `php artisan make:resource ProductResource` | JSON response transformer |
| `php artisan make:policy ProductPolicy --model=Product` | Model authorization rules |
| `php artisan make:job ProcessPurchase` | Background job |
| `php artisan make:command ImportProducts` | Custom Artisan command |
| `php artisan make:notification PurchaseConfirmed` | Notification class |
| `php artisan make:mail PurchaseReceipt` | Email class |
| `php artisan make:class Actions/ConfirmPurchase` | Plain PHP class for reusable logic |

Add `--no-interaction` for unattended generators. A Filament CRUD resource normally handles its own pages and routes: you do not need to generate a controller for it.

## 8. Database commands

```bash
php artisan migrate:status              # See what has run
php artisan migrate                    # Apply pending migrations
php artisan migrate:rollback --step=1   # Undo the last migration; inspect down() first
php artisan db:seed --class=ProductSeeder
php artisan db:show                     # Inspect configured database
php artisan db:table products           # Inspect a table
php artisan model:show Product          # Inspect model attributes/relationships
```

**Local disposable data only:** `php artisan migrate:fresh --seed` drops all tables, recreates them and runs seeders. Check the configured database before using it. Seeders can also change existing data: review them before running.

For existing/shared databases, add a new migration rather than editing a migration that has already been deployed.

## 9. Development, checks and debugging

```bash
# Discover commands / exact supported flags
php artisan list
php artisan help make:filament-resource
composer show --direct

# Frontend assets (Herd already serves this application)
npm run dev                            # Watch assets while developing
npm run build                          # Build production assets

# Tests and PHP formatting
php artisan make:test ProductResourceTest --phpunit --no-interaction
php artisan test --compact --filter=ProductResourceTest
php artisan test --compact
vendor/bin/pint --dirty --format agent  # After PHP edits in a Git checkout

# Routes and logs
php artisan route:list --path=admin
php artisan pail

# Queued jobs / scheduling, when your feature uses them
php artisan queue:work
php artisan queue:failed
php artisan schedule:list
php artisan schedule:work

# Public-disk uploads: create the configured storage symlink
php artisan storage:link
```

`make:test` scaffolds a test; write its assertions before relying on it. Feature tests go in `tests/Feature/` by default; add `--unit` for a unit test.

## 10. “Why isn’t it working?”

| Symptom | Check / command |
| --- | --- |
| Resource missing from sidebar | Correct panel, resource discovery, policy `viewAny()`, navigation settings |
| New resource not discovered after cached discovery | `php artisan filament:clear-cached-components` |
| Changed `.env` value ignored | `php artisan config:clear` |
| Old route definitions | `php artisan route:clear` |
| Old compiled Blade view | `php artisan view:clear` |
| Need to clear framework optimization caches | `php artisan optimize:clear` (also clears default application cache) |
| Need to clear Filament optimization caches | `php artisan filament:optimize-clear` |
| Vite manifest missing / assets outdated | `npm run build`, or keep `npm run dev` running |
| Column missing / SQL error | Migration status, active database connection, column names |
| Form value not saved | Field name, validation, model mass assignment and casts |
| Relation manager missing | Eloquent method exists, `getRelations()` registration, Edit/View page, permissions |
| Upload cannot be opened | Disk configuration, visibility, storage link and file permissions |

Use the command matching the symptom; clearing caches does not fix schema or authorization mistakes.

## Remember these first

```bash
php artisan make:model Product -mfs
php artisan migrate
php artisan make:filament-resource Product --generate --panel=admin --no-interaction
php artisan help make:filament-resource
```

## References

- [Filament 5 resources](https://filamentphp.com/docs/5.x/resources/overview)
- [Filament 5 relationships](https://filamentphp.com/docs/5.x/resources/managing-relationships)
- [Laravel 13 Eloquent](https://laravel.com/docs/13.x/eloquent)
- [Laravel 13 migrations](https://laravel.com/docs/13.x/migrations)
- Installed `php artisan list` and command help are the source for the flags listed here.
