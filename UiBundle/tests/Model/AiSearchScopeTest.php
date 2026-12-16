<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Model;

use c975L\UiBundle\Model\AiSearchScope;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

class AiSearchScopeTest extends TestCase
{
    // A scope applied to a request is read back from it, a request without one or none at all giving the site search
    public function testAppliedScopeIsReadBack(): void
    {
        $request = new Request();
        $this->assertNull(AiSearchScope::of($request));
        $this->assertNull(AiSearchScope::of(null));

        $scope = new AiSearchScope('/catalog/item-1/ask', 'A question about item-1?', "What is item-1?\nWhere is item-2?");
        $scope->applyTo($request);

        $this->assertSame($scope, AiSearchScope::of($request));
    }

    // Anything else left on the attribute is not taken for a scope
    public function testForeignAttributeIsIgnored(): void
    {
        $request = new Request();
        $request->attributes->set(AiSearchScope::ATTRIBUTE, ['url' => '/item-1']);

        $this->assertNull(AiSearchScope::of($request));
    }
}
