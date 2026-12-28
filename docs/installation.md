# Installation

## Installation

```bash
composer require 2lenet/config-bundle
```

If the package is not found, add the repository to your `composer.json` first:

```json
{
    "url": "https://github.com/2lenet/ConfigBundle",
    "type": "git"
}
```

## Setting up

The bundle is flexible and built to suit your project: it is shipped only with a trait to use in your own config
entity, and a Symfony repository ready to use.

### The entity

Create in your entity directory the class `Config`, which has to implement `ConfigInterface`. If no customization is
needed you can use:

```php
<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Lle\ConfigBundle\Traits\ConfigTrait;
use App\Repository\ConfigRepository;
use Lle\ConfigBundle\Contracts\ConfigInterface;

#[ORM\Entity(repositoryClass: ConfigRepository::class)]
class Config implements ConfigInterface
{
    use ConfigTrait;
}
```

### The repository

Your repository has to extend the `AbstractConfigRepository` of the bundle:

```php
<?php

namespace App\Repository;

use App\Entity\Config;
use Doctrine\Persistence\ManagerRegistry;
use Lle\ConfigBundle\Repository\AbstractConfigRepository;
use Lle\ConfigBundle\Service\CacheManager;

/**
 * @method Config|null find($id, $lockMode = null, $lockVersion = null)
 * @method Config|null findOneBy(array $criteria, array $orderBy = null)
 * @method Config[]    findAll()
 * @method Config[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ConfigRepository extends AbstractConfigRepository
{
    public function __construct(ManagerRegistry $registry, CacheManager $cacheManager)
    {
        parent::__construct($cacheManager, $registry, Config::class);
    }
}
```

### The configuration

In `config/packages/doctrine.yaml`:

```yaml
doctrine:
    orm:
        resolve_target_entities:
            Lle\ConfigBundle\Contracts\ConfigInterface: App\Entity\Config
```

The options of the bundle are all optional (`config/packages/lle_config.yaml`):

```yaml
lle_config:
    using_tenant: false  # one value per tenant on top of the global one, see the multi-tenant recipe
    tenant_service: null # id of a service implementing Lle\ConfigBundle\Contracts\TenantInterface
    group_roles: false   # access by group, see the group roles recipe
```

### The routes

In `config/routes.yaml`:

```yaml
lle_config:
    resource: "@LleConfigBundle/Resources/config/routes.yaml"
```

### The migration

Generate the migration:

```bash
bin/console make:migration
```

Check that the changes are correct and execute them:

```bash
bin/console doctrine:migrations:migrate
```

You are ready to go!

## Permissions

The configuration screen is a [Crudit](https://github.com/2lenet/CruditBundle) screen: its users need the usual
`ROLE_CONFIG_INDEX`, `ROLE_CONFIG_SHOW` and `ROLE_CONFIG_EDIT` credentials. To restrict the groups of configurations
one by one, see [Restrict access by group](group_roles.md).
