<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Account;

use c975L\ConfigBundle\Account\PasskeyAccountProvider;
use c975L\ConfigBundle\Entity\Passkey;
use c975L\ConfigBundle\Repository\PasskeyRepository;
use c975L\ConfigBundle\Service\PasskeyManager;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use PHPUnit\Framework\TestCase;

class PasskeyAccountProviderTest extends TestCase
{
    // The section shows without any device, the button adding this one standing in it, and the export names each without its key
    public function testTheDevicesAreShownAndExported(): void
    {
        $passkey = new Passkey()->setLabel('iPhone')->setRecord('{"key":1}');

        $this->assertSame([$passkey], $this->provider([$passkey])->getAccountSections(new UserStub())[0]['context']['passkeys']);
        $this->assertCount(1, $this->provider([])->getAccountSections(new UserStub()));

        $data = $this->provider([$passkey])->getAccountData(new UserStub());
        $this->assertSame(['device', 'creation', 'lastUse'], array_keys($data['passkeys'][0]));
        $this->assertSame([], $this->provider([])->getAccountData(new UserStub()));
    }

    // Off, the table may not even be there: it is not read
    public function testOffReadsNothing(): void
    {
        $repository = $this->createMock(PasskeyRepository::class);
        $repository->expects($this->never())->method('findByUser');
        $provider = new PasskeyAccountProvider($repository, $this->createStub(PasskeyManager::class));

        $this->assertSame([], $provider->getAccountSections(new UserStub()));
        $this->assertSame([], $provider->getAccountData(new UserStub()));
    }

    /** @param list<Passkey> $passkeys */
    private function provider(array $passkeys): PasskeyAccountProvider
    {
        $repository = $this->createStub(PasskeyRepository::class);
        $repository->method('findByUser')->willReturn($passkeys);
        $manager = $this->createStub(PasskeyManager::class);
        $manager->method('isEnabled')->willReturn(true);

        return new PasskeyAccountProvider($repository, $manager);
    }
}
