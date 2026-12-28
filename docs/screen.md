# The configuration screen

Values are edited in place on the list (`/config`), through the Crudit `editdata` route. The bundle requires Crudit
1.24.2 or later: `editdata` (`lle_crudit.eip_strict`, enabled by default) only accepts the fields returned by
`getEipFields()`. The bundle declares there the value field of each type (`valueBool`, `valueString` for String and
Password, `valueText`, `valueInt`, `valueFloat`), editable only on a configuration of that type. Any other field
(`group`, `valueType`, `tri`…) is refused with a 403. Nothing to configure in the application.

## What can be done

- **Edit** the value of a configuration, in place on the list. An empty number is refused, not silently ignored.
- **Delete** a configuration (`POST /config/delete/{id}`, with `ROLE_CONFIG_DELETE`). It needs the same rights as
  editing its value, and its cache entry is removed with it.
- **Export** (`ROLE_CONFIG_EXPORT`): the groups, codes and types are listed, never the values, and only the lines the
  user can see.
- **Create** is not offered: the configurations are created by your code (`init*()`, `get*()`, warm-up). The inherited
  Crudit pages `/config/new` and `/config/edit/{id}` answer 404.

There is no optimistic lock: when two people edit the same value, the last write wins and the first one is not warned.

## Pagination

The list displays up to 500 configurations on one page. Beyond that, the group sidebar only lists the groups of the
current page. With `group_roles`, only the lines of the groups the user can see count towards these 500.

## Refresh the cache

`/config/refresh-cache` is a `POST` with the Crudit CSRF token and needs `ROLE_CONFIG_REFRESH_CACHE`. See [Cache](cache.md).
