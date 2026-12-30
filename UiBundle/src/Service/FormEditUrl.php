<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Controller\Management\FormCrudController;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Repository\FormRepository;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;

// "Edit this block" on a form block opens the Form's own screen, null for others or unknown names
class FormEditUrl
{
    public static function build(AdminUrlGeneratorInterface $adminUrlGenerator, FormRepository $formRepository, Block $block): ?string
    {
        if ('form' !== $block->getKind()) {
            return null;
        }

        $name = (string) ($block->getData()['name'] ?? '');
        $form = '' === $name ? null : $formRepository->findOneBy(['name' => $name]);

        if (null === $form) {
            return null;
        }

        return $adminUrlGenerator
            ->unsetAll()
            ->setController(FormCrudController::class)
            ->setAction('edit')
            ->setEntityId($form->getId())
            ->generateUrl();
    }
}
