<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Mcp;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

// The two checks a tool runs as its back office screen does: the role the screen asks, named by its config entry, and the entity's own constraints before a flush, each refusal shown to the agent as a tool error
class McpGuard
{
    public function __construct(
        private readonly Security $security,
        private readonly ConfigServiceInterface $configService,
        private readonly ValidatorInterface $validator,
    ) {
    }

    // Refused unless the account holds the role the config entry names ("site-role-editor", "site-role-admin")
    public function role(string $configKey, string $refusal): void
    {
        if (!$this->security->isGranted((string) $this->configService->get($configKey))) {
            throw new ToolCallException($refusal);
        }
    }

    // Refused with every message of the entity's constraints, those of the class included (UniqueEntity, When), as its form runs them
    public function valid(object $entity): void
    {
        $violations = $this->validator->validate($entity);
        if (0 === \count($violations)) {
            return;
        }

        $messages = [];
        foreach ($violations as $violation) {
            $messages[] = ('' === $violation->getPropertyPath() ? '' : $violation->getPropertyPath() . ': ') . $violation->getMessage();
        }

        throw new ToolCallException(implode(' ', $messages));
    }
}
