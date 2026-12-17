# Cache

Values are read from a PSR-6 cache pool first, then from the database.

## Key

The key of an entry is a hash of the group, the label, the type and the tenant. A group or a label may contain any
character, two different configurations never share an entry. The key changed with version 1.7: see
[UPGRADE-1.7.md](../UPGRADE-1.7.md).

## What is cached

- A value is written to the cache when it is read or written. A value that becomes `null` is removed from it.
- A `Password` is **never** written to the cache: it is read from the database on each call.
- Deleting a configuration from the screen removes its entry.
- There is no expiration.

## Refresh

The `/config/refresh-cache` route rewrites the cache from the database. It only answers to a `POST` with the Crudit CSRF
token (`csrf_token('crudit')` in the `_token` field) and needs the `ROLE_CONFIG_REFRESH_CACHE` role. A `GET` answers 405.

Use it when the database was changed outside of the bundle, or after a `set*()` inside a transaction that was rolled
back: the cache is written right after the flush, before the commit.

To remove the entries of configurations that no longer exist, clear the pool:

```bash
bin/console cache:pool:clear cache.app
```
