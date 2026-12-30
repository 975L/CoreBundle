<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// What the site keeps between two calls of a mobile app, which holds no session: found again by a key only that app was given, forgotten once taken or too old
class OneTimeStore
{
    public function __construct(
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cache,
    ) {
    }

    // Kept under a key made here, unless the caller already has one nobody can guess (a challenge)
    public function keep(string $kind, string $value, int $seconds, ?string $key = null): string
    {
        $key ??= bin2hex(random_bytes(32));
        $item = $this->cache->getItem(self::id($kind, $key));
        $this->cache->save($item->set($value)->expiresAfter($seconds));

        return $key;
    }

    // What was kept, left in place
    public function read(string $kind, string $key): ?string
    {
        $item = $this->cache->getItem(self::id($kind, $key));
        $value = $item->isHit() ? $item->get() : null;

        return \is_string($value) ? $value : null;
    }

    // What was kept, good for this once
    public function take(string $kind, string $key): ?string
    {
        $value = $this->read($kind, $key);
        $this->cache->deleteItem(self::id($kind, $key));

        return $value;
    }

    private static function id(string $kind, string $key): string
    {
        return 'c975l_once.' . $kind . '.' . hash('sha256', $key);
    }
}
