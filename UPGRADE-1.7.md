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

or call `/config/refresh-cache`, which only rewrites the entries of the existing configurations.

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
