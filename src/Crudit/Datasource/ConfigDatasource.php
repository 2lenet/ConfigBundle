<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Crudit\Datasource;

use Doctrine\ORM\EntityManagerInterface;
use Lle\ConfigBundle\Contracts\ConfigInterface;
use Lle\ConfigBundle\Contracts\TenantInterface;
use Lle\ConfigBundle\Security\ConfigAccessChecker;
use Lle\ConfigBundle\Service\ValueFieldResolver;
use Lle\CruditBundle\Datasource\AbstractDoctrineDatasource;
use Lle\CruditBundle\Datasource\DatasourceParams;
use Doctrine\ORM\QueryBuilder;
use Lle\CruditBundle\Filter\FilterState;
use Lle\ConfigBundle\Service\CacheManager;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class ConfigDatasource extends AbstractDoctrineDatasource
{
    public const VALUE_TYPE_FIELD = 'valueType';
    public const ACCESS_DENIED_MESSAGE = 'Configuration change not allowed for this group.';

    public function __construct(
        EntityManagerInterface $entityManager,
        FilterState $filterState,
        protected CacheManager $cache,
        protected ParameterBagInterface $parameterBag,
        protected ConfigAccessChecker $accessChecker,
        protected ?TenantInterface $tenantService = null,
        protected ValueFieldResolver $valueFieldResolver = new ValueFieldResolver(),
    ) {
        parent::__construct($entityManager, $filterState);
    }

    public function getClassName(): string
    {
        $metadata = $this->entityManager->getClassMetadata(ConfigInterface::class);

        return $metadata->name;
    }

    /**
     * A configuration of a group the user cannot see is "not found" (show page, in-place edit).
     */
    public function get($id): ?object
    {
        /** @var ConfigInterface|null $config */
        $config = parent::get($id);
        if ($config === null || !$this->canView($config) || !$this->belongsToCurrentTenant($config)) {
            return null;
        }

        return $config;
    }

    /**
     * With "using_tenant", only the global configurations and the ones of the current tenant are reachable: the lines
     * of the other tenants are neither listed, counted nor completed (the list, the count and the autocomplete all
     * start from this query).
     */
    public function buildQueryBuilder(?DatasourceParams $requestParams): QueryBuilder
    {
        $qb = $this->restrictToVisibleGroups(parent::buildQueryBuilder($requestParams));

        if (!$this->isUsingTenant()) {
            return $qb;
        }

        $tenantId = $this->getCurrentTenantId();
        if ($tenantId === null) {
            return $qb->andWhere('root.tenantId IS NULL');
        }

        return $qb
            ->andWhere('(root.tenantId IS NULL OR root.tenantId = :lle_config_tenant)')
            ->setParameter('lle_config_tenant', $tenantId);
    }

    public function list(?DatasourceParams $requestParams): iterable
    {
        // the query only returns the visible groups (restrictToVisibleGroups()); the rights are checked again,
        // once per group, behind it
        $visibleGroups = [];
        /** @var ConfigInterface[] $list */
        $list = array_filter(
            [...parent::list($requestParams)],
            function (ConfigInterface $config) use (&$visibleGroups): bool {
                $group = (string) $config->getGroup();

                return $visibleGroups[$group] ??= $this->canView($config);
            },
        );

        $resultWithTenant = [];
        foreach ($list as $item) {
            if ($item->getTenantId()) {
                $resultWithTenant[] = $item->getLabel() . '-' . $item->getGroup();
            }
        }

        $result = [];
        foreach ($list as $item) {
            if ($item->getTenantId() || !in_array($item->getLabel() . '-' . $item->getGroup(), $resultWithTenant)) {
                $result[] = $item;
            }
        }

        return $result;
    }

    /**
     * Same configurations as list() (visible groups, tenant line instead of the global one), whatever the page:
     * the pager compares it with the page size.
     */
    public function count(?DatasourceParams $requestParams): int
    {
        $allPagesParams = $requestParams === null ? null : (clone $requestParams)->setLimit(0)->setOffset(0);

        return count([...$this->list($allPagesParams)]);
    }

    /**
     * Same rights as an in-place edit: a configuration of a group the user cannot see is "not found", one they can
     * only read (or a Password without the SECRET role) is refused. A tenant only deletes its own rows (it then goes
     * back to the global value); a global row is only deleted without a tenant. The cache entry goes with the row, otherwise the
     * deleted value would still be served by the repository.
     */
    public function delete($id): bool
    {
        /** @var ConfigInterface|null $config */
        $config = $this->get($id);
        if ($config === null) {
            return false;
        }

        // the row of a tenant is the tenant's; a global row is the one of every tenant, only the global scope removes it
        if (!$this->accessChecker->canEditValue($config)
            || ($this->isUsingTenant() && $config->getTenantId() !== $this->getCurrentTenantId())
        ) {
            throw new AccessDeniedException(self::ACCESS_DENIED_MESSAGE);
        }

        $deleted = parent::delete($id);
        if ($deleted) {
            $this->cache->delete($config);
        }

        return $deleted;
    }

    /**
     * @param ConfigInterface $resource
     */
    public function save(object $resource): bool
    {
        if (!$this->canSave($resource)) {
            // the in-place edit has already changed the entity: reload it so that a later flush() cannot write it
            if ($this->entityManager->contains($resource)) {
                $this->entityManager->refresh($resource);
            }

            throw new AccessDeniedException(self::ACCESS_DENIED_MESSAGE);
        }

        // an empty text field arrives as null: store an empty string ("0" is a value, not an empty field)
        if (in_array($resource->getValueType(), [ConfigInterface::PASSWORD, ConfigInterface::STRING]) && $resource->getValueString() === null) {
            $resource->setValueString('');
        }
        if (in_array($resource->getValueType(), [ConfigInterface::TEXT]) && $resource->getValueText() === null) {
            $resource->setValueText('');
        }
        // an empty number is refused (0 is a value): reload the entity so that a later flush() cannot write it, and
        // answer "not saved" so that the user is told, instead of a silent success
        if (
            ($resource->getValueType() === ConfigInterface::INT && $resource->getValueInt() === null)
            || ($resource->getValueType() === ConfigInterface::FLOAT && $resource->getValueFloat() === null)
        ) {
            $this->entityManager->refresh($resource);

            return false;
        }

        /** @var bool $usingTenant */
        $usingTenant = $this->parameterBag->get('lle_config.using_tenant');
        if (!$usingTenant || ($this->tenantService && $resource->getTenantId() === $this->tenantService->getTenantId())) {
            parent::save($resource);

            /** @var ConfigInterface $resource */
            $this->cache->set($resource);
        } else {
            $configWithTenant = $this->entityManager->getRepository(ConfigInterface::class)->findOneBy([
                'label' => $resource->getLabel(),
                'group' => $resource->getGroup(),
                'tenantId' => $this->tenantService ? $this->tenantService->getTenantId() : null
            ]);

            if ($configWithTenant) {
                $configWithTenant
                    ->setValueType((string) $resource->getValueType())
                    ->setValueBool($resource->getValueBool())
                    ->setValueString($resource->getValueString())
                    ->setValueText($resource->getValueText())
                    ->setValueInt($resource->getValueInt())
                    ->setValueFloat($resource->getValueFloat());

                $this->entityManager->refresh($resource);

                parent::save($configWithTenant);

                /** @var ConfigInterface $resource */
                $this->cache->set($configWithTenant);
            } else {
                /** @var ConfigInterface $config */
                $config = $this->newInstance();
                $config
                    ->setLabel((string) $resource->getLabel())
                    ->setGroup((string) $resource->getGroup())
                    ->setValueType((string) $resource->getValueType())
                    ->setValueBool($resource->getValueBool())
                    ->setValueString($resource->getValueString())
                    ->setValueText($resource->getValueText())
                    ->setValueInt($resource->getValueInt())
                    ->setValueFloat($resource->getValueFloat())
                    ->setTri($resource->getTri())
                    ->setTenantId($this->tenantService?->getTenantId());

                $this->entityManager->refresh($resource);

                parent::save($config);

                /** @var ConfigInterface $resource */
                $this->cache->set($config);
            }
        }

        return true;
    }

    /**
     * With "group_roles", the groups the user cannot see are left out by the query itself: the pagination (limit and
     * offset) then applies to the visible lines, not to the whole table. The rights are those of the current request,
     * they are computed again on each query.
     */
    protected function restrictToVisibleGroups(QueryBuilder $qb): QueryBuilder
    {
        if (!$this->accessChecker->isEnabled()) {
            return $qb;
        }

        /** @var array<array{group: ?string}> $rows */
        $rows = $this->entityManager->createQueryBuilder()
            ->select('DISTINCT config.group AS group')
            ->from($this->getClassName(), 'config')
            ->where('config.group IS NOT NULL')
            ->getQuery()
            ->getArrayResult();

        $groups = array_values(array_filter(
            array_map(static fn (array $row): string => (string) $row['group'], $rows),
            fn (string $group): bool => $this->accessChecker->canView($group),
        ));

        $conditions = [];
        if ($groups !== []) {
            $conditions[] = 'root.group IN (:lle_config_groups)';
            $qb->setParameter('lle_config_groups', $groups);
        }
        if ($this->accessChecker->canView(null)) {
            $conditions[] = 'root.group IS NULL';
        }

        return $qb->andWhere($conditions === [] ? '1 = 0' : '(' . implode(' OR ', $conditions) . ')');
    }

    protected function isUsingTenant(): bool
    {
        return (bool) $this->parameterBag->get('lle_config.using_tenant');
    }

    protected function getCurrentTenantId(): ?int
    {
        return $this->tenantService?->getTenantId() ?: null;
    }

    /**
     * A global line (no tenant) is reachable by every tenant: editing it creates the line of the current tenant.
     */
    protected function belongsToCurrentTenant(ConfigInterface $config): bool
    {
        if (!$this->isUsingTenant() || $config->getTenantId() === null) {
            return true;
        }

        return $config->getTenantId() === $this->getCurrentTenantId();
    }

    protected function canView(ConfigInterface $config): bool
    {
        return $this->accessChecker->canView($config->getGroup());
    }

    /**
     * Defence in depth behind the editdata checks of Crudit (getEipFields(), lle_crudit.eip_strict), rights checked
     * on the stored configuration: only the value field of the stored type may change. Any other change (group,
     * valueType, tri, another value field, a field added later to the entity…) is refused, otherwise a secret could
     * be turned into a plain value or a configuration moved to a group the user can edit.
     */
    protected function canSave(ConfigInterface $config): bool
    {
        if (!$this->accessChecker->isEnabled()) {
            return true;
        }

        $storedData = $this->entityManager->getUnitOfWork()->getOriginalEntityData($config);
        $storedValueType = $storedData[self::VALUE_TYPE_FIELD] ?? $config->getValueType();
        $editableField = $this->valueFieldResolver->getFieldFor(is_string($storedValueType) ? $storedValueType : null);
        $metadata = $this->entityManager->getClassMetadata($config::class);
        foreach ($storedData as $field => $storedValue) {
            if ($field !== $editableField && $metadata->hasField($field) && $metadata->getFieldValue($config, $field) !== $storedValue) {
                return false;
            }
        }

        return $this->accessChecker->canEditValue($config);
    }
}
