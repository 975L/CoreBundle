<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Service\UserFormSeeder;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Repository\FormRepository;

// Whether registration is open, read from the register Form itself so no config flag can drift from it
class RegistrationStatusProvider implements StatusProviderInterface
{
    public function __construct(
        private readonly FormRepository $formRepository,
    ) {
    }

    public function getStatusKey(): string
    {
        return 'registration';
    }

    // "open" and "form" tell closed from never seeded, only counts and booleans leaving the site
    /** @return array<string, mixed> */
    public function getStatusData(): array
    {
        $form = $this->formRepository->findOneBy(['action' => UserFormSeeder::REGISTER_ACTION]);

        if (!$form instanceof Form) {
            return ['open' => false, 'form' => 'absent'];
        }

        return [
            'open' => $form->isEnabled(),
            'form' => $form->isEnabled() ? 'enabled' : 'disabled',
        ];
    }
}
