<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Field;

use c975L\UiBundle\Field\ReportStateField;
use c975L\UiBundle\Form\ReportStateType;
use PHPUnit\Framework\TestCase;

class ReportStateFieldTest extends TestCase
{
    // An unmapped field over the kind given, keyed by id unless told otherwise
    public function testTheFieldNamesItsKindAndKey(): void
    {
        $byId = ReportStateField::new('catalog')->getAsDto();
        $bySlug = ReportStateField::new('catalog')->keyedBy('slug')->getAsDto();

        $this->assertSame(ReportStateType::class, $byId->getFormType());
        $this->assertSame([false, 'catalog', 'id'], [$byId->getFormTypeOption('mapped'), $byId->getFormTypeOption('report_type'), $byId->getFormTypeOption('key_property')]);
        $this->assertSame('slug', $bySlug->getFormTypeOption('key_property'));
    }
}
