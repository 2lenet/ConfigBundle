<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Controller\Crudit;

use Doctrine\ORM\EntityManagerInterface;
use Lle\ConfigBundle\Contracts\ConfigInterface;
use Lle\ConfigBundle\Crudit\Config\ConfigCrudConfig;
use Lle\ConfigBundle\Service\CacheManager;
use Lle\CruditBundle\Controller\AbstractCrudController;
use Lle\CruditBundle\Controller\TraitCrudController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/config')]
class ConfigController extends AbstractCrudController
{
    use TraitCrudController;

    public function __construct(
        ConfigCrudConfig $config,
        protected CacheManager $cache,
        protected EntityManagerInterface $em,
    ) {
        $this->config = $config;
    }

    /**
     * The configurations are created by the code (init*(), get*()) and only their value is edited, in place on the
     * list (editdata). The inherited creation and edit pages have no field to show (getFields() is empty for them): a
     * posted form would create an empty row. The routes stay (same names) and answer 404.
     */
    #[Route('/new')]
    public function new(Request $request): Response
    {
        throw new NotFoundHttpException();
    }

    #[Route('/edit/{id}')]
    public function edit(Request $request, mixed $id): Response
    {
        throw new NotFoundHttpException();
    }

    /**
     * POST with the CSRF token of Crudit (`csrf_token('crudit')` in the `_token` field), like the other actions that
     * write: a link or an image on another site cannot trigger it.
     */
    #[Route('/refresh-cache', methods: ['POST'])]
    public function refreshCache(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CONFIG_REFRESH_CACHE');

        if (!$this->isCsrfValid($request)) {
            return $this->redirectInvalidCsrf($request);
        }

        $configs = $this->em->getRepository(ConfigInterface::class)
            ->findAll();
        foreach ($configs as $config) {
            $this->cache->set($config);
        }

        return $this->redirectToRoute('lle_config_crudit_config_index');
    }
}
