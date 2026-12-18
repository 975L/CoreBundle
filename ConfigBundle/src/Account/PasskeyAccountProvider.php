<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Account;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\Passkey;
use c975L\ConfigBundle\Repository\PasskeyRepository;
use c975L\ConfigBundle\Service\PasskeyManager;

// The devices opening the account with a fingerprint or a face, on the member's page (/account) and in the export of their data; nothing while the site does not offer it, its table perhaps not even there
class PasskeyAccountProvider implements AccountSectionProviderInterface, AccountDataProviderInterface
{
    public function __construct(
        private readonly PasskeyRepository $passkeyRepository,
        private readonly PasskeyManager $passkeyManager,
    ) {
    }

    // One section, shown even without any device so that a member finds where to add this one
    public function getAccountSections(UserInterface $user): array
    {
        if (!$this->passkeyManager->isEnabled()) {
            return [];
        }

        return [[
            'title' => 'label.passkeys',
            'translation_domain' => 'config',
            'template' => '@c975LConfig/account/_passkeys.html.twig',
            'context' => ['passkeys' => $this->passkeyRepository->findByUser($user)],
            'position' => 0,
        ]];
    }

    // Each device, its name and its dates
    public function getAccountData(UserInterface $user): array
    {
        if (!$this->passkeyManager->isEnabled()) {
            return [];
        }

        $passkeys = array_map(static fn (Passkey $passkey): array => [
            'device' => $passkey->getLabel(),
            'creation' => $passkey->getCreation()->format(\DATE_ATOM),
            'lastUse' => $passkey->getLastUse()?->format(\DATE_ATOM),
        ], $this->passkeyRepository->findByUser($user));

        return [] === $passkeys ? [] : ['passkeys' => $passkeys];
    }
}
