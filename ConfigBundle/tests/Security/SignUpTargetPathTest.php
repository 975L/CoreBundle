<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Security;

use c975L\ConfigBundle\Security\SignUpTargetPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

// The page a visitor signing up was heading to, read from the session and kept in it as a path of this site only
class SignUpTargetPathTest extends TestCase
{
    // A URL keeps its path and query, its host dropped
    public function testCurrentReadsTheSavedPageAsAPath(): void
    {
        $request = $this->request();
        $request->getSession()->set('_security.main.target_path', 'https://example.test/catalog/item-1?tab=2');

        $this->assertSame('/catalog/item-1?tab=2', $this->targetPath($request)->current());
    }

    // From the console, or a session holding no such page, there is nothing to carry
    public function testCurrentIsNullWithoutARequestOrAPage(): void
    {
        $this->assertNull(new SignUpTargetPath(new RequestStack(), $this->createStub(Security::class))->current());
        $this->assertNull($this->targetPath($this->request())->current());
    }

    // What a browser could read as another host is never kept
    #[DataProvider('foreignPaths')]
    public function testKeepRefusesWhatLeadsElsewhere(string $url): void
    {
        $request = $this->request();
        $this->targetPath($request)->keep($request, $url);

        $this->assertNull($request->getSession()->get('_security.main.target_path'));
    }

    /** @return iterable<string, array{string}> */
    public static function foreignPaths(): iterable
    {
        yield 'double slash after the host' => ['https://example.test//evil.example/catalog'];
        yield 'backslash' => ['/\evil.example/catalog'];
        yield 'relative' => ['catalog'];
        yield 'empty' => [''];
    }

    // A path of this site is kept as the page signing in lands on
    public function testKeepSavesAPathOfThisSite(): void
    {
        $request = $this->request();
        $this->targetPath($request)->keep($request, '/account/children');

        $this->assertSame('/account/children', $request->getSession()->get('_security.main.target_path'));
    }

    private function request(): Request
    {
        $request = Request::create('/');
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }

    private function targetPath(Request $request): SignUpTargetPath
    {
        return new SignUpTargetPath(new RequestStack([$request]), $this->createStub(Security::class));
    }
}
