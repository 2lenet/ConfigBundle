<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Contracts;

interface TenantInterface
{
    public function getTenantId(): ?int;
}
