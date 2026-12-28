# Customization

If you need more options or entity fields you can add them in your entity class:

```php
<?php

namespace App\Entity;

use App\Repository\ConfigRepository;
use Doctrine\ORM\Mapping as ORM;
use Lle\ConfigBundle\Contracts\ConfigInterface;
use Lle\ConfigBundle\Traits\ConfigTrait;

#[ORM\Entity(repositoryClass: ConfigRepository::class)]
class Config implements ConfigInterface
{
    use ConfigTrait;

    #[ORM\ManyToOne(targetEntity: Establishment::class, inversedBy: 'configs')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Establishment $establishment = null;

    public function getEstablishment(): ?Establishment
    {
        return $this->establishment;
    }

    public function setEstablishment(?Establishment $establishment): self
    {
        $this->establishment = $establishment;

        return $this;
    }
}
```

You may also need more options than the ones in the repository file, in that case create a new repository class in your
project. Don't forget to update the namespace used in your entity (see the previous example).

Only the value fields of the configuration are editable from the configuration screen: a field you add is never written
from there (see [The configuration screen](screen.md)).
