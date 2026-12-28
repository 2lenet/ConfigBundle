# Upgrade from 1.6 to 1.7

ConfigBundle 1.7 fixes the points of the security audit of the bundle. This file lists, for each change, what to check
in your project. It is completed as the points are delivered.

The commands below are run from the root of your project.

## Checklist

### 1. Clear the configuration cache (S1)

The cache key of a configuration is now a hash of its group, label, type and tenant. Before, these parts were joined
with `_`, which a group or a label may contain: `CONFIG_api` / `secret` and `CONFIG` / `api_secret` shared the same
entry, so one configuration could be served with the value of the other.

The old entries are no longer read (the first read of a key creates its entry again from the database), but they stay
in the cache pool until it is cleared. To remove them:

```bash
bin/console cache:pool:clear cache.app
```

or use the cache refresh (see item 7), which only rewrites the entries of the existing configurations.

`CacheManager::generateCacheKey()` keeps its signature. If you build the key yourself, for example to clear one entry,
call this method instead of rebuilding the string.

### 2. Deleting a configuration needs the right to edit it (S2)

`POST /config/delete/{id}` (route inherited from Crudit, `ROLE_CONFIG_DELETE`) used to delete any configuration
the user could see. With the `group_roles` option enabled, it now needs the same rights as the in-place edit:

- the group must be visible, otherwise the configuration is "not found" and nothing is deleted;
- `ROLE_CONFIG_ACTION_EDIT_GROUP_<GROUP>` (or `ROLE_CONFIG_ACTION_EDIT_ALL`), otherwise the answer is 403;
- for a Password, `ROLE_CONFIG_ACTION_SECRET_GROUP_<GROUP>` (or `_ALL`) too.

The cache entry of the configuration is removed with the row: before, `get*()` kept serving the deleted value from the
cache. A key that is read again after its deletion is created with its default value.

With the option disabled (default), nothing changes: `ROLE_CONFIG_DELETE` is enough.

Check who holds `ROLE_CONFIG_DELETE`:

```bash
grep -rn "ROLE_CONFIG_DELETE" config/ src/
```

New public method: `CacheManager::delete(ConfigInterface $config)`. If you override `ConfigDatasource`, keep its
`delete()` or call the parent one.

### 3. Require Crudit 1.24.2 (S5)

`composer.json` now requires `2lenet/crudit-bundle: ^1.24.2` (it was `^1.12`).
The configuration screen relies on routes that Crudit inherited from its controller. The versions before 1.24 still had
the flaws fixed in 1.23 and 1.24 (sort injected in the query, autocomplete without role, delete and workflow in GET
without CSRF token, creation through `/editdata/0`…), and 1.24.2 carries further security fixes. Before 1.21,
`getEipFields()` was not even called, so `editdata` accepted any field of the entity.

```bash
composer require "2lenet/crudit-bundle:^1.24.2" "2lenet/config-bundle:^1.7"
```

Read the `UPGRADE-1.23.md` and `UPGRADE-1.24.md` files of Crudit first: they ask for new roles and change some
behaviours of your own screens.

### 4. Multi-tenant: the screen only reaches its own tenant (S4)

Only with `using_tenant: true`. The configuration screen listed, counted and loaded the lines of **every** tenant, and
a global line was hidden as soon as any tenant overrode it. It now filters on the current tenant, given by
`tenant_service` (`getTenantId()`):

- the list, the count and the autocomplete contain the global lines (no tenant) and the lines of the current tenant;
  a global line is hidden only by an override of the **current** tenant;
- a direct URL (`show`, `editdata`, `delete`) on a line of another tenant answers "not found";
- editing a global line still creates the line of the current tenant, the global one is left untouched;
- deleting a line of the tenant brings back the global value (the global line is untouched). A global line can only be
  deleted without a tenant (`getTenantId()` returns `null`), with or without the `using_tenant` option.

Without `tenant_service`, the current tenant is `null`: only the global lines are reachable.

If your project already filters the table with a Doctrine SQL filter on `tenantId`, keep it: both work together.
Nothing changes with `using_tenant: false`.

New protected methods of `ConfigDatasource`: `isUsingTenant()`, `getCurrentTenantId()`, `belongsToCurrentTenant()`.
If you override `buildQueryBuilder()`, call the parent one.

### 5. Passwords are no longer in the cache (S3)

A `Password` is no longer written to the cache pool (`cache.app`: files of `var/`, a shared Redis…).
`CacheManager::set()` ignores it, `CacheManager::get()` returns `null` for it: `getPassword()` reads the database on each call. Clear the pool once (step 1) so that the entries written by
1.6 disappear: they hold the secrets in clear.

Nothing else changes for the passwords (storage, screen, edit field).

### 6. The pages `new` and `edit` answer 404 (L5)

`/config/new` and `/config/edit/{id}` were inherited from Crudit with no field to show (`getFields()` is empty for
them): posting the creation form inserted an empty row (SQL error, or a row without group). Both routes keep their
names and now answer 404. The value is still edited in place on the list (`/config/editdata/{id}`), nothing else
changes.

If one of your screens links to one of these two routes, remove the link. If you override `ConfigController`, keep
the two methods.

### 7. `/config/refresh-cache` is a POST with a CSRF token (L6)

The route was a GET that rewrote the whole cache with no token: any page could trigger it with a link or an image.
It now accepts **POST only** and checks the CSRF token of Crudit (`_token` field, `csrf_token('crudit')`); with a bad
or expired token the user is sent back with the usual Crudit message. `ROLE_CONFIG_REFRESH_CACHE` is still required.

Replace every link to it by a form:

```twig
<form method="post" action="{{ path('lle_config_crudit_config_refreshcache') }}">
    <input type="hidden" name="_token" value="{{ csrf_token('crudit') }}">
    <button type="submit" class="btn btn-secondary">{{ 'Refresh the cache'|trans }}</button>
</form>
```

Search your menus and templates for the old link:

```bash
grep -rn "refresh-cache\|refreshcache" templates/ src/ config/
```

### 8. Creation of a missing key: concurrent requests (L2)

`get*()` and `init*()` create a missing key with a plain `INSERT` after a lookup, and nothing prevents two requests
(or the warm-up and a page, at a deployment) from creating the same key twice.

- When the table has several rows for the same key, the **oldest** one (lowest `id`) is now always read, instead of an
  arbitrary one.
- If your table has a unique constraint on the key, the `INSERT` of the second request no longer fails with
  `UniqueConstraintViolationException`: the row of the first one is read.

The bundle cannot declare the constraint itself (it belongs to your entity, and a `NULL` tenant is never "equal" to
another in a unique index on MySQL and PostgreSQL, so it only protects the rows of a tenant). To forbid duplicates of
the global rows too, add it to the entity of your project and handle the `NULL` tenant in a migration, for example
with a functional unique index on `("group", label, COALESCE(tenant_id, 0))` where your database supports it.
Remove the duplicates first.

Inside a transaction, PostgreSQL aborts the transaction after the failed `INSERT`: create the keys (warm-up) before
opening it.

### 9. Group roles: the pagination applies to the visible lines (Q1, Q2)

With `group_roles`, `ConfigDatasource::list()` used to cut the page (500 lines) first, then hide the groups the user
cannot see: a page could hold mostly hidden lines, and visible lines beyond the 500th never showed up. The query now
only selects the visible groups, so the page and the count are those of the visible lines. It costs one more small
query (`SELECT DISTINCT group`) each time the list or the count is built.

The role decisions are still computed on each request (they depend on the user), but once per group and no longer once
per line, and the slug of a group is remembered.

New protected method of `ConfigDatasource`: `restrictToVisibleGroups()`. If you override `buildQueryBuilder()`, call
the parent one. Nothing changes without `group_roles`.

### 10. `get_config_value()` only reads, and follows the tenant (L7)

The Twig function `get_config_value(type, group, label, default)` used to create the missing key (with the default as
value) and always returned the **global** value, even when the current tenant had its own line. It now:

- **never writes**: a missing key gives the default and is not created. A template (a mail template, a CMS page…) can
  no longer fill the table with keys of its choice. The keys must exist: create them with the warm-up
  (`lle:config:warmup`) or with `init*()` in your code. Before, a key used only in a template appeared on the
  configuration screen after the first rendering; it no longer does until it is created.
- with `using_tenant: true` and a `tenant_service`, returns the value of the **current tenant** if it has one, the
  global value otherwise, like the configuration screen. Without `using_tenant` or without `tenant_service`, nothing
  changes: the global value.

Check the keys your templates read:

```bash
grep -rn "get_config_value" templates/ src/
```

and make sure each of them is declared in a warm-up. A tenant that has no line of its own costs one more query per
reading (the absence of a line is not cached).

New public method of the repository: `AbstractConfigRepository::readValue()` (read only, with the tenant fallback).
The Password type is unchanged.

### 11. A value that becomes empty leaves the cache (Q3)

`CacheManager::set()` wrote nothing when the value was `null`, so the previous value kept being served until the entry
was cleared. It now removes the entry: the next reading goes to the database. Nothing to do.

Still true: the cache has no expiry, and `/config/refresh-cache` rewrites the entries of the existing configurations but
cannot list (so cannot remove) entries of configurations that no longer exist: clear the pool
(`bin/console cache:pool:clear cache.app`) after a manual cleanup of the table.

### 12. Tenant 0 and empty numbers (Q4)

- A `$tenantId` of `0` is "no tenant" everywhere (it already was for the lookup and the cache key). `get*()` and
  `init*()` with `0` used to insert a row with `tenantId = 0` that no reading found again, so the key was inserted
  again on each call. The row is now created as a global one (`tenantId = NULL`). If your table already holds rows with
  `tenant_id = 0`, they are never read: delete them or set the column to `NULL`:

  ```sql
  SELECT * FROM config WHERE tenant_id = 0;
  ```

- An **empty Int or Float** typed in the screen used to be dropped without a word (the cell looked saved). It is now
  refused with the usual in-place edit error message, and the stored value is kept. `0` is still a value.

### 13. Validation of the bundle configuration (Q5)

`lle_config.using_tenant` is now a boolean node, like `group_roles`: it accepts `true`, `false` and an environment
variable (`using_tenant: '%env(bool:CONFIG_TENANT)%'`), which the previous check could refuse. A value that is not a
boolean gives a clear error instead of "Invalid alignment value".

`lle_config.tenant_service` must be a non-empty service id (an explicit `null` is accepted, like leaving the key out).
`using_tenant: true` without `tenant_service` is still accepted: no tenant is known, so only the global lines are
reachable and editing one saves it (see the multi-tenant item above). A tenant `0` returned by the service is also
"no tenant", on the screen as in the repository. Nothing to do unless one of your values was invalid.

### 14. Typing (Q6)

`declare(strict_types=1)` is now in every file of the bundle, and `ConfigInterface::__toString()` has its return type
(`: string`, the one `ConfigTrait` already had). Nothing to do if your entity uses `ConfigTrait`. If it implements
`ConfigInterface` by hand, declare `__toString(): string`.

### 15. Declared dependencies (Q8)

`composer.json` now declares the packages the bundle uses directly (`symfony/config`, `console`,
`dependency-injection`, `http-foundation`, `http-kernel`, `routing`, `service-contracts`, `psr/cache`,
`doctrine/dbal`). They were already installed through `symfony/framework-bundle` and Doctrine, with the same version
ranges: nothing changes in practice, but `composer why` and Dependabot now see them.

The service definitions no longer register the bundle class and the `DependencyInjection` classes as services, and
`ConfigExtension` no longer lists the entity manager twice. Nothing to do.

### 16. The credential warm-up follows the activated bundles (Q8)

`ConfigCredentialWarmup` (the `ROLE_CONFIG_ACTION_*` roles of `lle:credential:warmup`) is now registered when the
credential bundle is **activated in the kernel** (`config/bundles.php`), not merely installed in `vendor/`: an installed
but disabled bundle no longer breaks the container. Nothing to do if you use the credential bundle normally.

### 17. Repository: one template for the six types (Q7)

`AbstractConfigRepository` repeated the same get / set / init code six times (once per type). The public methods keep
their names and signatures; the logic now lives in private helpers, so a fix applies to all the types. Nothing to do.
`ConfigDatasource::copyValue()` (protected) copies the type and the value fields in `save()`: if you override `save()`,
you can call it.

