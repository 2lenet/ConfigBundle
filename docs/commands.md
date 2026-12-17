# Commands

## Initialise new configurations (warm-up)

A command allows you to initialise new configurations. We suggest to execute it every time your app starts.

```bash
bin/console lle:config:warmup
```

To configure the default values, create a class that implements `WarmupInterface`:

```php
<?php

namespace App\Warmup;

use Lle\ConfigBundle\Contracts\WarmupInterface;
use Lle\ConfigBundle\Repository\AbstractConfigRepository;

class ConfigWarmup implements WarmupInterface
{
    public function warmup(AbstractConfigRepository $configRepository): void
    {
        $configRepository->initBool('CONFIG', 'active', true);
        $configRepository->initPassword('CONFIG', 'api_secret', '');
    }
}
```

Do not use `set*()` there, because it would overwrite the values already defined.

The configurations are created by your code (`init*()`, `get*()`, warm-up): a configuration that was never created does
not appear on the screen, and `get_config_value()` does not create it.
