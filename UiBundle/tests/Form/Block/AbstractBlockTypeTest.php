<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Form\Block;

use c975L\UiBundle\Form\Block\AbstractBlockType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AbstractBlockTypeTest extends TestCase
{
    // A block's data is its own array and no object, whichever bundle ships the kind
    public function testABlockFormHoldsAnArrayReadInTheUiDomain(): void
    {
        $type = new class extends AbstractBlockType {
        };

        $this->assertSame(['data_class' => null, 'translation_domain' => 'ui'], $this->resolve($type));
    }

    public function testABundleNamesItsOwnDomain(): void
    {
        $type = new class extends AbstractBlockType {
            protected const string TRANSLATION_DOMAIN = 'catalog';
        };

        $this->assertSame('catalog', $this->resolve($type)['translation_domain']);
    }

    /** @return array<string, mixed> */
    private function resolve(AbstractBlockType $type): array
    {
        $resolver = new OptionsResolver();
        $type->configureOptions($resolver);

        return $resolver->resolve();
    }
}
