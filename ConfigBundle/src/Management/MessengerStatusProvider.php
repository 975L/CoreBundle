<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use Symfony\Component\Messenger\Transport\Receiver\MessageCountAwareInterface;
use Symfony\Component\Messenger\Transport\Receiver\ReceiverInterface;
use Symfony\Contracts\Service\ServiceProviderInterface;

// Counts waiting and failed queue messages, the only sign of a stopped worker, never exposing payloads
class MessengerStatusProvider implements StatusProviderInterface
{
    // Both nullable: a site can run without Messenger at all, and one running it without a failure transport has no such alias - neither is a reason to fail the whole report (see the "@?" in services.yaml).
    public function __construct(
        private readonly ?ServiceProviderInterface $receiverLocator = null,
        private readonly ?ReceiverInterface $failureReceiver = null,
    ) {
    }

    public function getStatusKey(): string
    {
        return 'messenger';
    }

    // Counts per countable transport and the failure transport name, uncountable ones left out rather than zero
    /** @return array<string, mixed> */
    public function getStatusData(): array
    {
        if (null === $this->receiverLocator) {
            return ['transports' => [], 'failureTransport' => null];
        }

        $counts = [];
        $failureTransport = null;

        // Keys by object since each transport is listed under service id and short name, keeping the short name
        foreach (array_keys($this->receiverLocator->getProvidedServices()) as $name) {
            try {
                $receiver = $this->receiverLocator->get($name);
            } catch (\Throwable) {
                continue;
            }

            if (null !== $this->failureReceiver && $receiver === $this->failureReceiver) {
                $failureTransport = $name;
            }

            if (!$receiver instanceof MessageCountAwareInterface) {
                continue;
            }

            try {
                $counts[spl_object_id($receiver)] = [$name, $receiver->getMessageCount()];
            } catch (\Throwable) {
                // A transport whose broker is down costs its own line and not the section: the others are still worth reporting, and this one's silence is already visible as a missing name
                continue;
            }
        }

        $transports = [];
        foreach ($counts as [$name, $count]) {
            $transports[$name] = $count;
        }

        ksort($transports);

        return [
            'transports' => $transports,
            'failureTransport' => $failureTransport,
        ];
    }
}
