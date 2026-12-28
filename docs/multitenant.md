# Multi-tenant

A configuration can exist once globally, and once more for each tenant.

## Enabling

Create a service implementing `Lle\ConfigBundle\Contracts\TenantInterface`, which returns the id of the current tenant
(or `null` when the user has none):

```php
<?php

namespace App\Service;

use Lle\ConfigBundle\Contracts\TenantInterface;

class TenantService implements TenantInterface
{
    public function getTenantId(): ?int
    {
        // the tenant of the connected user
    }
}
```

```yaml
# config/packages/lle_config.yaml
lle_config:
    using_tenant: true
    tenant_service: App\Service\TenantService
```

`tenant_service` must be the id of a service. Without it, no tenant is known: every user is handled as a user
without tenant.

## In your code

- Without a `$tenantId`, `get*()`, `set*()` and `init*()` only touch the global value. A `$tenantId` of `0` means "no
  tenant" as well.
- With a `$tenantId`, they read and write the value of that tenant, which is kept apart from the global one.
- In Twig, `get_config_value()` returns the value of the current tenant if it has one, otherwise the global value.

## On the configuration screen

- A user **with a tenant** sees the lines of their tenant and, for what their tenant has not overridden, the global
  lines. The lines of the other tenants are neither listed nor found by a direct URL.
- Editing a global line creates the line of the current tenant. Deleting a line of the tenant brings back the global
  value.
- A user **without a tenant** only sees the global lines and edits them.
- A global line is only deleted by a user without a tenant, with or without the `using_tenant` option.

## Limits

- **Pagination.** The groups the user can see are filtered by the query, before the pagination. The choice between the
  global line and the line of the tenant is made afterwards, in PHP, on the page loaded: with more lines than the page
  size (500), a page can show the global value while the value of the tenant is on the next page, and hold fewer lines
  than expected. The count loads the lines for the same reason.
- **Twig and PHP do not fall back the same way.** `get_config_value()` reads without creating: a tenant without a line
  gets the global value. `get*()` with a `$tenantId` creates the line of the tenant with the default you give, which
  then hides the global value. Create the lines of the tenants you need on purpose (`init*()` with the `$tenantId`).
- If the line of the tenant exists but holds no value (`null`), `get_config_value()` returns the default you give, not
  the global value.
