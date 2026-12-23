<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Listener;

use c975L\ConfigBundle\Listener\AppErrorFormatListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class AppErrorFormatListenerTest extends TestCase
{
    // JSON on the app's API even when html is asked for, the visitor's own choice anywhere else
    #[DataProvider('paths')]
    public function testTheFormatOfAnError(string $path, string $expected): void
    {
        $request = Request::create($path, server: ['HTTP_ACCEPT' => 'text/html']);

        new AppErrorFormatListener()(new ExceptionEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, new NotFoundHttpException()));

        self::assertSame($expected, $request->getPreferredFormat());
    }

    /** @return iterable<string, array{string, string}> */
    public static function paths(): iterable
    {
        yield 'the api' => ['/app/api/item-1', 'json'];
        yield 'the page the app opens in the browser' => ['/app/connect', 'html'];
        yield 'a page of the site' => ['/item-1', 'html'];
        yield 'a path only containing the prefix' => ['/item-1/app/api/item-1', 'html'];
    }
}
