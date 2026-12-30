<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Controller\Management\MediaCrudController;
use Doctrine\Persistence\Proxy;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Attribute\AsTwigFunction;

// Back-office edit url for the pencils: cached fragments are shared, so urls stay outside them; the CRUD is found by name, Management\<Entity>CrudController
class EntityEditUrlExtension
{
    private const string ENTITY_SEGMENT = '\\Entity\\';

    private const string CRUD_SEGMENT = '\\Controller\\Management\\';

    private const string KIND = '__kind__';

    private const string ID = '__id__';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly ?Security $security = null,
    ) {
    }

    // Null for anyone but an editor, and for an entity no CRUD edits: the template then writes no attribute at all
    #[AsTwigFunction('entity_edit_url')]
    public function editUrl(object $entity): ?string
    {
        if (!$this->canEdit() || !method_exists($entity, 'getId') || null === $entity->getId()) {
            return null;
        }

        // A lazily fetched entity is handed over as a proxy, whose class extends the entity's and names no CRUD
        $class = $entity instanceof Proxy ? (string) get_parent_class($entity) : $entity::class;
        $crudController = str_replace(self::ENTITY_SEGMENT, self::CRUD_SEGMENT, $class) . 'CrudController';

        if (!str_contains($class, self::ENTITY_SEGMENT) || !class_exists($crudController)) {
            return null;
        }

        return $this->generate($crudController, (string) $entity->getId());
    }

    // Edit url with "__kind__" and "__id__" placeholders from the media CRUD, so the router supplies the prefix; null for non-editors or without pretty urls
    #[AsTwigFunction('entity_edit_pattern')]
    public function editPattern(): ?string
    {
        if (!$this->canEdit()) {
            return null;
        }

        $url = $this->generate(MediaCrudController::class, self::ID);
        $segment = '/media/' . self::ID . '/';

        if (null === $url || !str_contains($url, $segment)) {
            return null;
        }

        return str_replace($segment, '/' . self::KIND . '/' . self::ID . '/', $url);
    }

    // The editor role, the one blocks answer to too (see components/Blocks/Blocks.html.twig), so a pencil on a block and on a fiche are shown to the same people
    private function canEdit(): bool
    {
        $role = (string) $this->configService->get('site-role-editor');

        return null !== $this->security && '' !== $role && $this->security->isGranted($role);
    }

    // EasyAdmin's route cache may be empty while the compiled routes are fresh, and losing the pencil beats a 500 on a public page - the same guard BlockEditUrlRegistry takes
    private function generate(string $crudController, string $id): ?string
    {
        try {
            return $this->adminUrlGenerator
                ->unsetAll()
                ->setController($crudController)
                ->setAction(Action::EDIT)
                ->setEntityId($id)
                ->generateUrl();
        } catch (\Throwable) {
            return null;
        }
    }
}
