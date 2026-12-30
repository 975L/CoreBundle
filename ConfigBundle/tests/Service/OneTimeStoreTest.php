<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Service\OneTimeStore;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

// What is kept is read as often as wished and taken once, by its key and its kind
class OneTimeStoreTest extends TestCase
{
    public function testWhatIsKeptIsTakenOnce(): void
    {
        $store = new OneTimeStore(new ArrayAdapter());
        $key = $store->keep('grant', 'value', 60);

        $this->assertSame('value', $store->read('grant', $key));
        $this->assertNull($store->read('nonce', $key));
        $this->assertSame('value', $store->take('grant', $key));
        $this->assertNull($store->take('grant', $key));
    }

    // A key of the caller's own may hold anything, the raw bytes of a challenge included
    public function testAKeyOfTheCallerIsUsedAsItIs(): void
    {
        $store = new OneTimeStore(new ArrayAdapter());
        $key = random_bytes(32);

        $this->assertSame($key, $store->keep('challenge', 'value', 60, $key));
        $this->assertNull($store->take('challenge', 'other'));
        $this->assertSame('value', $store->take('challenge', $key));
    }

    public function testWhatIsTooOldIsForgotten(): void
    {
        $store = new OneTimeStore(new ArrayAdapter());

        $this->assertNull($store->read('grant', $store->keep('grant', 'value', 0)));
    }
}
