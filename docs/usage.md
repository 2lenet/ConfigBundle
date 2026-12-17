# Read and write configurations

## General overview

To use the bundle, inject the config repository in your services and use one of the [available methods](#available-methods).
`get*()` and `init*()` create the configuration with its default value when it does not exist yet.

## Supported configurations

| Type       | Constant                    | Stored in     | Notes                                                              |
|------------|-----------------------------|---------------|--------------------------------------------------------------------|
| `Bool`     | `ConfigInterface::BOOL`     | `valueBool`   | Switch.                                                            |
| `String`   | `ConfigInterface::STRING`   | `valueString` | Short text.                                                        |
| `Text`     | `ConfigInterface::TEXT`     | `valueText`   | Long text (textarea).                                              |
| `Int`      | `ConfigInterface::INT`      | `valueInt`    | Integer.                                                           |
| `Float`    | `ConfigInterface::FLOAT`    | `valueFloat`  | Decimal number.                                                    |
| `Password` | `ConfigInterface::PASSWORD` | `valueString` | Secret: masked on the screen. See [group roles](group_roles.md).   |

A `Password` is stored like a `String` (it is **not encrypted** in the database), but it is **never written to the
cache pool**: the other values stay cached, `getPassword()` reads the database on each call. The difference is also on
the screen: the value is masked, never sent to the browser without the SECRET role of its group (when the `group_roles`
option is enabled) and it is edited in a `password` input.

## Available methods

Every method belongs to your config repository (`AbstractConfigRepository`). The optional `$tenantId` is explained in
[Reading and writing](#reading-and-writing).

| Type       | Read                                                                          | Write                                                                     | Initialise (keeps an existing value)                                         |
|------------|-------------------------------------------------------------------------------|---------------------------------------------------------------------------|------------------------------------------------------------------------------|
| `Bool`     | `getBool($group, $label, bool $default, ?int $tenantId = null): bool`         | `setBool($group, $label, bool $value, ?int $tenantId = null): void`       | `initBool($group, $label, bool $default, ?int $tenantId = null): bool`       |
| `String`   | `getString($group, $label, string $default, ?int $tenantId = null): string`   | `setString($group, $label, string $value, ?int $tenantId = null): void`   | `initString($group, $label, string $default, ?int $tenantId = null): string` |
| `Text`     | `getText($group, $label, string $default, ?int $tenantId = null): string`     | `setText($group, $label, string $value, ?int $tenantId = null): void`     | `initText($group, $label, string $default, ?int $tenantId = null): string`   |
| `Int`      | `getInt($group, $label, int $default, ?int $tenantId = null): int`            | `setInt($group, $label, int $value, ?int $tenantId = null): void`         | `initInt($group, $label, int $default, ?int $tenantId = null): int`          |
| `Float`    | `getFloat($group, $label, float $default = 0, ?int $tenantId = null): float`  | `setFloat($group, $label, float $value, ?int $tenantId = null): void`     | `initFloat($group, $label, float $default, ?int $tenantId = null): float`    |
| `Password` | `getPassword($group, $label, string $default, ?int $tenantId = null): string` | `setPassword($group, $label, string $value, ?int $tenantId = null): void` | `initPassword($group, $label, string $default, ?int $tenantId = null): string` |

```php
$apiUrl = $configRepository->getString('Saferpay', 'url', 'https://example.test');
$secret = $configRepository->getPassword('Saferpay', 'password', '');
$configRepository->setBool('Mails', 'copy', true, $tenantId);
```

`getPassword()` returns the real value: the masking only concerns the configuration screen, not your code.

## Reading and writing

- Without a `$tenantId`, the methods read and write the global value only (`tenantId IS NULL`), never the value of a
  tenant. A `$tenantId` of `0` means "no tenant" as well.
- `get*()` and `init*()` create a missing key with its default by a plain `INSERT` on the config table: they never flush
  the EntityManager, so the pending changes of the calling code are left untouched. When two requests create the same
  key at the same time, the one that loses reads the row of the other.
- `set*()` is a write: it flushes the EntityManager, then writes the value to the cache. Called inside a transaction
  that is rolled back afterwards, the cache keeps a value that was never committed: [refresh the cache](cache.md) or
  call `set*()` once the transaction is committed.

## Twig

```twig
{{ get_config_value('type', 'group', 'label', 'default') }}
```

`type` is one of `Bool`, `String`, `Text`, `Int`, `Float` or `Password`. The default is converted to that type, and an
unknown type returns `null`.

The function only **reads**: a missing key is not created, it gives the default. Create your keys with the
[warm-up](commands.md) or with `init*()`, otherwise they do not appear on the configuration screen. With the
`using_tenant` option and a `tenant_service`, the value of the current tenant is returned if it has one, otherwise the
global value (like the configuration screen); without them, the global value.

> Avoid printing a `Password` in a template.
